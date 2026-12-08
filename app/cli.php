<?php
/**
 * CLI: impor + hitung + validasi, dan pembanding terhadap acuan Python.
 *
 * Pemakaian:
 *   php app/cli.php all <csv> [--db=path]
 *   php app/cli.php validate [--db=path]
 *   php app/cli.php parity <reference.json> [--db=path]
 */

declare(strict_types=1);

require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/importer.php';
require_once __DIR__ . '/lib/compute.php';
require_once __DIR__ . '/lib/validate.php';
require_once __DIR__ . '/lib/rekap.php';

function arg(array $argv, int $i, string $default = ''): string
{
    return $argv[$i] ?? $default;
}

function opsiDb(array $argv): ?string
{
    foreach ($argv as $a) {
        if (str_starts_with($a, '--db=')) {
            return substr($a, 5);
        }
    }
    return null;
}

function cetakValidasi(array $lap): void
{
    printf("\n== Validasi (%d baris%s) ==\n", $lap['jumlah_baris'],
        $lap['bulan'] ? ', bulan ' . $lap['bulan'] : '');

    /** @var LaporanKolom $k */
    foreach ($lap['kolom'] as $k) {
        printf(
            "  %s: cocok=%d dalam_toleransi=%d tidak_cocok=%d tak_terbanding=%d (%.2f%%%s)\n",
            $k->kolom, $k->cocok, $k->dalamToleransi, $k->tidakCocok, $k->takTerbanding,
            $k->persen(),
            ($k->selisihTodo || $k->selisihDijelaskan)
                ? ", {$k->selisihTodo} TODO, {$k->selisihDijelaskan} dijelaskan"
                : ''
        );
    }
    $diluar = 0;
    foreach ($lap['kolom'] as $k) {
        $diluar += $k->selisihDiluarTodo();
    }
    echo "\n  Selisih DI LUAR TODO terbuka: $diluar\n";
}

function perintahAll(array $argv, ?string $db): int
{
    $csv = arg($argv, 2);
    if ($csv === '' || !is_file($csv)) {
        fwrite(STDERR, "CSV tidak ditemukan: $csv\n");
        return 2;
    }
    $pdo = db_siapkan(db_connect($db));

    $info = impor_csv($pdo, $csv);
    printf(
        "Impor: berkas=%s encoding=%s sha256=%s dibaca=%d kosong=%d valid=%d baru=%d diperbarui=%d pegawai=%d\n",
        $info['berkas'], $info['encoding'], substr($info['sidik_jari'], 0, 12),
        $info['baris_dibaca'], $info['baris_kosong'], $info['baris_valid'],
        $info['baris_baru'], $info['baris_diperbarui'], $info['pegawai']
    );

    $sesi = db_terapkan_pegawai_sesi_resmi($pdo);
    printf(
        "Sesi: SESI I = %s; SESI II = %d pegawai\n",
        implode(', ', $sesi['sesi_1']), $sesi['jumlah_sesi_2']
    );

    $h = hitung_semua($pdo);
    printf("Baris dihitung: %d\n", $h['baris_dihitung']);

    cetakValidasi(validasi($pdo));
    return 0;
}

function perintahValidate(array $argv, ?string $db): int
{
    $pdo = db_siapkan(db_connect($db));
    cetakValidasi(validasi($pdo));
    return 0;
}

/** Bandingkan hasil PHP dengan acuan JSON dari versi Python. */
function perintahParity(array $argv, ?string $db): int
{
    $refPath = arg($argv, 2);
    if (!is_file($refPath)) {
        fwrite(STDERR, "reference.json tidak ditemukan: $refPath\n");
        return 2;
    }
    $ref = json_decode(file_get_contents($refPath), true, 512, JSON_THROW_ON_ERROR);
    $pdo = db_siapkan(db_connect($db));

    $gagal = 0;

    // 1) absensi_hitung
    $refHitung = [];
    foreach ($ref['hitung'] as $r) {
        $refHitung[$r['nip'] . '|' . $r['tgl']] = $r;
    }
    $phpHitung = [];
    foreach ($pdo->query('SELECT * FROM absensi_hitung') as $r) {
        $phpHitung[$r['nip'] . '|' . $r['tgl']] = $r;
    }

    printf("baris hitung: python=%d php=%d\n", count($refHitung), count($phpHitung));
    if (count($refHitung) !== count($phpHitung)) {
        $gagal++;
    }

    $kolomCek = [
        'menit_terlambat', 'toleransi_ganti', 'dihitung_terlambat',
        'durasi_dihitung_menit', 'durasi_pulang_cepat', 'sumber_durasi', 'catatan',
        'mulai_detik', 'selesai_standar_detik', 'sesi', 'grup_hari',
    ];
    $beda = [];
    foreach ($refHitung as $kunci => $r) {
        if (!isset($phpHitung[$kunci])) {
            $beda[] = "$kunci: hilang di PHP";
            $gagal++;
            continue;
        }
        foreach ($kolomCek as $kol) {
            $a = $r[$kol] ?? null;
            $b = $phpHitung[$kunci][$kol] ?? null;
            if ($a === null && $b === null) {
                continue;
            }
            if ((string) $a !== (string) $b) {
                $beda[] = "$kunci.$kol: python=" . var_export($a, true) . ' php=' . var_export($b, true);
                $gagal++;
            }
        }
    }
    printf("perbedaan baris hitung: %d\n", count($beda));
    foreach (array_slice($beda, 0, 20) as $b) {
        echo "  $b\n";
    }

    // 2) rekap (tampilan MASUK/KELUAR)
    $refRekap = $ref['rekap'];
    $phpRekap = ambil_rekap($pdo, '2026-11');
    printf("baris rekap: python=%d php=%d\n", count($refRekap), count($phpRekap));
    if (count($refRekap) !== count($phpRekap)) {
        $gagal++;
    }
    $bedaRekap = [];
    foreach ($refRekap as $i => $r) {
        $p = $phpRekap[$i] ?? null;
        if ($p === null) {
            $bedaRekap[] = "index $i hilang";
            $gagal++;
            continue;
        }
        foreach (KOLOM_REKAP as $kol) {
            $a = $r[$kol] ?? null;
            $b = $p[$kol] ?? null;
            if ((string) $a !== (string) $b) {
                $bedaRekap[] = "$i.$kol: python=" . var_export($a, true) . ' php=' . var_export($b, true);
                $gagal++;
            }
        }
    }
    printf("perbedaan rekap: %d\n", count($bedaRekap));
    foreach (array_slice($bedaRekap, 0, 20) as $b) {
        echo "  $b\n";
    }

    // 3) ringkasan validasi
    $lap = validasi($pdo, '2026-11');
    foreach ($ref['validasi'] as $nama => $refKol) {
        $k = $lap['kolom'][$nama] ?? null;
        if ($k === null) {
            echo "  validasi $nama: tidak ada di PHP\n";
            $gagal++;
            continue;
        }
        $pasangan = [
            'cocok' => $k->cocok,
            'dalam_toleransi' => $k->dalamToleransi,
            'tidak_cocok' => $k->tidakCocok,
            'tak_terbanding' => $k->takTerbanding,
            'selisih_todo' => $k->selisihTodo,
            'selisih_dijelaskan' => $k->selisihDijelaskan,
            'selisih_diluar_todo' => $k->selisihDiluarTodo(),
        ];
        foreach ($pasangan as $f => $nilai) {
            if ((int) $refKol[$f] !== (int) $nilai) {
                echo "  validasi $nama.$f: python={$refKol[$f]} php=$nilai\n";
                $gagal++;
            }
        }
    }

    echo $gagal === 0
        ? "\nHASIL: IDENTIK dengan acuan Python.\n"
        : "\nHASIL: $gagal perbedaan.\n";
    return $gagal === 0 ? 0 : 1;
}

$perintah = arg($argv, 1);
$db = opsiDb($argv);

try {
    switch ($perintah) {
        case 'all':
            exit(perintahAll($argv, $db));
        case 'validate':
            exit(perintahValidate($argv, $db));
        case 'parity':
            exit(perintahParity($argv, $db));
        default:
            fwrite(STDERR, "Perintah: all <csv> | validate | parity <ref.json>\n");
            exit(2);
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL: ' . $e->getMessage() . "\n");
    exit(2);
}
