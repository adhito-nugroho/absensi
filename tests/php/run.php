<?php
/**
 * Test tanpa framework: jalankan dengan `php tests/php/run.php`.
 *
 * Fokus utama: angka rumus harus sama dengan acuan Python
 * (tests/fixtures/reference.json), plus test unit aturan.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/lib/db.php';
require_once dirname(__DIR__, 2) . '/app/lib/importer.php';
require_once dirname(__DIR__, 2) . '/app/lib/compute.php';
require_once dirname(__DIR__, 2) . '/app/lib/validate.php';
require_once dirname(__DIR__, 2) . '/app/lib/rekap.php';
require_once dirname(__DIR__, 2) . '/app/lib/excel.php';

$ROOT = dirname(__DIR__, 2);
$CONTOH = $ROOT . '/data/absen_harian_2026-11.csv';
$REF = $ROOT . '/tests/fixtures/reference.json';

$lulus = 0;
$gagal = 0;
$pesanGagal = [];

function cek(string $nama, bool $ok, string $detail = ''): void
{
    global $lulus, $gagal, $pesanGagal;
    if ($ok) {
        $lulus++;
        return;
    }
    $gagal++;
    $pesanGagal[] = $detail === '' ? $nama : "$nama -- $detail";
}

function cek_sama(string $nama, $harap, $dapat): void
{
    cek($nama, $harap === $dapat, 'harap=' . var_export($harap, true)
        . ' dapat=' . var_export($dapat, true));
}

function dbMemori(): PDO
{
    static $n = 0;
    $n++;
    $path = sys_get_temp_dir() . "/uji_php_$n.db";
    if (is_file($path)) {
        unlink($path);
    }
    return db_connect($path);
}

function sesiSeninKamis(): array
{
    return [parse_waktu('08:00:00'), parse_waktu('16:00:00')];
}

/** Helper hitung dengan nilai bawaan seperti test Python. */
function hitungUji(
    string $hari,
    string $masuk,
    string $keluar,
    ?array $sesi = null,
    ?array $override = null,
    string $approve = '',
    ?array $aturan = null,
    string $ijin = '',
    int $lupa = 0
): array {
    if ($sesi === null) {
        $sesi = akhir_pekan($hari) ? [null, null] : sesiSeninKamis();
    }
    return hitung_baris([
        'hari' => $hari,
        'ijin_approve' => $approve,
        'waktu_masuk' => $masuk,
        'waktu_keluar' => $keluar,
        'sesi_mulai' => $sesi[0],
        'sesi_selesai' => $sesi[1],
        'mulai_override' => $override[0] ?? null,
        'selesai_override' => $override[1] ?? null,
        'istirahat_menit' => 60,
        'batas_toleransi_menit' => 30,
        'durasi_ijin_menit' => 510,
        'aturan_ijin' => $aturan,
        'ijin' => $ijin,
        'lupa_absen_menit' => $lupa,
    ]);
}

const ATURAN_UJI = [
    'DLLK' => ['arti' => 'DLLK', 'menit' => 510, 'syarat' => 'selalu', 'keterangan' => 'DL'],
    'DLLK-S' => ['arti' => 'DLLK-S', 'menit' => 0, 'syarat' => 'selalu', 'keterangan' => 'DL'],
    'DLDK-S' => ['arti' => 'DLDK-S', 'menit' => 510, 'syarat' => 'selalu', 'keterangan' => 'DL'],
    'DLDK-P' => ['arti' => 'DLDK-P', 'menit' => 510, 'syarat' => 'selalu', 'keterangan' => 'DL'],
    'KTL' => ['arti' => 'KTL', 'menit' => 0, 'syarat' => 'selalu', 'keterangan' => 'DL'],
    'KTL-S' => ['arti' => 'KTL-S', 'menit' => 510, 'syarat' => 'ada_timestamp', 'keterangan' => 'DL'],
    'LA' => ['arti' => 'LA', 'menit' => 510, 'syarat' => 'selalu', 'keterangan' => 'LA(Suket)'],
    'CS' => ['arti' => 'CS', 'menit' => 450, 'syarat' => 'selalu', 'keterangan' => 'CS'],
];

// ===================================================================
// 1. Lima kasus wajib dari data nyata
// ===================================================================
$h = hitungUji('Senin', '08:02', '19:16');
cek_sama('kasus a: terlambat', 2, $h['menit_terlambat']);
cek_sama('kasus a: toleransi', 2, $h['toleransi_ganti']);
cek_sama('kasus a: dihitung', 0, $h['dihitung_terlambat']);
cek_sama('kasus a: durasi', '10:14', format_hhmm($h['durasi_dihitung_menit']));

$h = hitungUji('Senin', '08:57', '19:53');
cek_sama('kasus b: terlambat', 57, $h['menit_terlambat']);
cek_sama('kasus b: toleransi', 30, $h['toleransi_ganti']);
cek_sama('kasus b: dihitung', 27, $h['dihitung_terlambat']);

$h = hitungUji('Rabu', '06:53', '16:00');
cek_sama('kasus c: terlambat', 0, $h['menit_terlambat']);
cek_sama('kasus c: durasi', '07:00', format_hhmm($h['durasi_dihitung_menit']));

$h = hitungUji('Jumat', '08:05', '22:20',
    [parse_waktu('07:30:00'), parse_waktu('16:30:00')]);
cek_sama('kasus d: terlambat', 35, $h['menit_terlambat']);
cek_sama('kasus d: toleransi', 30, $h['toleransi_ganti']);
cek_sama('kasus d: dihitung', 5, $h['dihitung_terlambat']);

$h = hitungUji('Senin', '06:51', '17:55', null,
    [parse_waktu('06:00:00'), parse_waktu('23:00:00')]);
cek_sama('kasus e: terlambat', 51, $h['menit_terlambat']);
cek_sama('kasus e: toleransi pakai selesai standar', 30, $h['toleransi_ganti']);
cek_sama('kasus e: dihitung', 21, $h['dihitung_terlambat']);

// ===================================================================
// 2. Toleransi ganti
// ===================================================================
cek_sama('toleransi nol bila tidak terlambat', 0,
    hitungUji('Senin', '07:30', '19:00')['toleransi_ganti']);
cek_sama('toleransi nol bila tanpa keluar', 0,
    hitungUji('Senin', '08:30', '')['toleransi_ganti']);
cek_sama('dihitung penuh bila tanpa keluar', 30,
    hitungUji('Senin', '08:30', '')['dihitung_terlambat']);
cek_sama('toleransi dibatasi batas', 10,
    hitungUji('Senin', '08:10', '17:00')['toleransi_ganti']);
cek_sama('toleransi tidak melebihi terlambat', 5,
    hitungUji('Senin', '08:05', '18:00')['toleransi_ganti']);
cek_sama('lembur nol bila pulang tepat', 0,
    hitungUji('Senin', '08:20', '16:00')['toleransi_ganti']);

// ===================================================================
// 3. Ijin
// ===================================================================
$h = hitungUji('Senin', '10:16', '16:05', null, null, 'Approve');
cek_sama('approve: menit terlambat tetap', 136, $h['menit_terlambat']);
cek_sama('approve: toleransi kosong', null, $h['toleransi_ganti']);
cek_sama('approve: dihitung kosong', null, $h['dihitung_terlambat']);
cek_sama('approve: durasi bila ada masuk', '08:30',
    format_hhmm(hitungUji('Senin', '07:10', '', null, null, 'Approve')['durasi_dihitung_menit']));
cek_sama('approve: durasi nol bila tanpa masuk', '00:00',
    format_hhmm(hitungUji('Senin', '', '', null, null, 'Approve')['durasi_dihitung_menit']));
$h = hitungUji('Senin', '08:57', '19:53', null, null, 'Not-Approve');
cek_sama('not-approve: diperlakukan normal', 57, $h['menit_terlambat']);

// ===================================================================
// 4. Akhir pekan
// ===================================================================
cek_sama('sabtu durasi nol', 0, hitungUji('Sabtu', '08:00', '16:00')['durasi_dihitung_menit']);
cek_sama('minggu durasi nol', 0, hitungUji('Minggu', '08:00', '16:00')['durasi_dihitung_menit']);
cek_sama('akhir pekan tanpa jadwal ditandai', true,
    str_contains(hitungUji('Sabtu', '10:00', '18:00')['catatan'], 'tanpa_jadwal'));
cek_sama('grup sabtu terpisah', GRUP_AKHIR_PEKAN, grup_hari('Sabtu'));

// ===================================================================
// 5. Pulang cepat + T5
// ===================================================================
cek_sama('pulang cepat dihitung', 26,
    hitungUji('Selasa', '06:34', '15:34')['durasi_pulang_cepat']);
cek_sama('pulang cepat kosong bila keluar lewat', null,
    hitungUji('Senin', '07:00', '17:00')['durasi_pulang_cepat']);
cek_sama('pulang cepat kosong bila disetujui', null,
    hitungUji('Selasa', '06:34', '15:34', null, null, 'Approve')['durasi_pulang_cepat']);
$h = hitungUji('Selasa', '06:16', '07:53');
cek_sama('T5: pulang cepat kosong', null, $h['durasi_pulang_cepat']);
cek_sama('T5: ditandai anomali', true,
    str_contains($h['catatan'], 'keluar_sebelum_jam_mulai_T5'));
cek_sama('pulang cepat tepat di jam mulai', 480,
    hitungUji('Senin', '07:00', '08:00')['durasi_pulang_cepat']);

// ===================================================================
// 6. Aturan ijin
// ===================================================================
cek_sama('kode ijin dipisah " - "', 'DLLK-S', kode_ijin('DLLK-S - Melakukan kegiatan'));
cek_sama('kode ijin kosong', '', kode_ijin(''));
cek_sama('DLLK penuh', 510,
    hitungUji('Senin', '', '', null, null, 'Approve', ATURAN_UJI, 'DLLK - dinas')['durasi_dihitung_menit']);
cek_sama('DLLK-S nol', 0,
    hitungUji('Senin', '06:27', '', null, null, 'Approve', ATURAN_UJI, 'DLLK-S - setengah')['durasi_dihitung_menit']);
cek_sama('DLDK-S penuh walau setengah hari', 510,
    hitungUji('Selasa', '06:31', '', null, null, 'Approve', ATURAN_UJI, 'DLDK-S - x')['durasi_dihitung_menit']);
cek_sama('DLDK-P penuh', 510,
    hitungUji('Selasa', '', '', null, null, 'Approve', ATURAN_UJI, 'DLDK-P - x')['durasi_dihitung_menit']);
cek_sama('KTL nol', 0,
    hitungUji('Senin', '', '', null, null, 'Approve', ATURAN_UJI, 'KTL - x')['durasi_dihitung_menit']);
cek_sama('KTL-S penuh bila ada absen', 510,
    hitungUji('Senin', '07:19', '', null, null, 'Approve', ATURAN_UJI, 'KTL-S - x')['durasi_dihitung_menit']);
cek_sama('KTL-S nol bila tanpa timestamp', 0,
    hitungUji('Rabu', '', '', null, null, 'Approve', ATURAN_UJI, 'KTL-S - x')['durasi_dihitung_menit']);
cek_sama('KTL-S penuh bila hanya keluar', 510,
    hitungUji('Senin', '', '16:03', null, null, 'Approve', ATURAN_UJI, 'KTL-S - x')['durasi_dihitung_menit']);
cek_sama('LA dengan surat penuh', 510,
    hitungUji('Rabu', '', '16:01', null, null, 'Approve', ATURAN_UJI, 'LA - lupa')['durasi_dihitung_menit']);
cek_sama('CS cuti sakit 07:30', 450,
    hitungUji('Senin', '', '', null, null, 'Approve', ATURAN_UJI, 'CS - cuti sakit')['durasi_dihitung_menit']);

// Kode belum dikenal -> cadangan 5b + ditandai
$h = hitungUji('Senin', '07:00', '', null, null, 'Approve', ATURAN_UJI, 'XYZ - baru');
cek_sama('kode baru pakai fallback', SUMBER_FALLBACK_5B, $h['sumber_durasi']);
cek_sama('kode baru ditandai', true, str_contains($h['catatan'], 'durasi_ijin_fallback_5b'));
cek_sama('kode baru tanpa masuk jadi nol', 0,
    hitungUji('Senin', '', '', null, null, 'Approve', ATURAN_UJI, 'XYZ - baru')['durasi_dihitung_menit']);

// Syarat tidak dikenal ditolak
$ditolak = false;
try {
    syarat_terpenuhi('entah', null, null);
} catch (Throwable $e) {
    $ditolak = true;
}
cek('syarat tidak dikenal ditolak', $ditolak);

// ===================================================================
// 7. Lupa absen tanpa surat
// ===================================================================
$h = hitungUji('Senin', '07:36', '', null, null, '', null, '', 0);
cek_sama('lupa absen: durasi 0', 0, $h['durasi_dihitung_menit']);
cek_sama('lupa absen: sumber ditandai', SUMBER_LUPA_ABSEN, $h['sumber_durasi']);
cek_sama('lupa absen: nilai dari konfigurasi', 510,
    hitungUji('Senin', '', '', null, null, '', null, '', 510)['durasi_dihitung_menit']);
cek_sama('absen lengkap bukan lupa absen', SUMBER_HITUNG,
    hitungUji('Senin', '07:30', '16:00')['sumber_durasi']);
cek_sama('absen lengkap durasi 7 jam', 420,
    hitungUji('Senin', '07:30', '16:00')['durasi_dihitung_menit']);

// ===================================================================
// 8. Parser
// ===================================================================
cek_sama('bersih trim', '0', bersih('  0 '));
cek_sama('parse_waktu menit', 510 * 60, parse_waktu('08:30'));
cek_sama('parse_waktu detik', 510 * 60 + 30, parse_waktu('08:30:30'));
cek_sama('parse_waktu invalid', null, parse_waktu('abc'));
cek_sama('parse_angka kode', 2, parse_angka_sumber('2 [H1]'));
cek_sama('parse_angka kosong', 0, parse_angka_sumber(''));
cek_sama('parse_angka tanpa digit', null, parse_angka_sumber('[H1]'));
cek_sama('ekstrak workcode', [28800, 57600],
    ekstrak_waktu_workcode('PEMPROV 5 HARI KERJA (2026) - SESI II 08:00:00 s/d 16:00:00'));
cek_sama('deteksi sesi I', SESI_1,
    deteksi_sesi_dari_workcode(['PEMPROV 5 HARI KERJA (2026) - SESI I 07:30:00 s/d 15:30:00']));
cek_sama('SESI II tidak terbaca SESI I', SESI_2,
    deteksi_sesi_dari_workcode(['PEMPROV 5 HARI KERJA (2026) - SESI II 08:00:00 s/d 16:00:00']));
cek_sama('format hhmm', '10:14', format_hhmm(614));

// ===================================================================
// 9. Integrasi: impor idempoten + angka validasi
// ===================================================================
// Berkas CSV mentah TIDAK disertakan di repository (berisi data pribadi),
// jadi bagian ini dilewati bila berkasnya tidak ada.
if (!is_file($CONTOH)) {
    echo "  (CSV contoh tidak ada, test integrasi & parity dilewati)\n";
    $pdo = null;
    goto ringkasan;
}

$pdo = dbMemori();
$info1 = impor_csv($pdo, $CONTOH);
cek_sama('impor: 1020 baris valid', 1020, $info1['baris_valid']);
cek_sama('impor: 64515 baris kosong', 64515, $info1['baris_kosong']);
cek_sama('impor: 34 pegawai', 34, $info1['pegawai']);
cek_sama('impor: semua baru', 1020, $info1['baris_baru']);

$info2 = impor_csv($pdo, $CONTOH);
cek_sama('impor ulang: tidak menambah', 1020,
    (int) $pdo->query('SELECT COUNT(*) FROM absensi_mentah')->fetchColumn());
cek_sama('impor ulang: 0 baru', 0, $info2['baris_baru']);

db_terapkan_pegawai_sesi_resmi($pdo);
$sesi = db_muat_pegawai_sesi($pdo);
cek_sama('sesi: 3 pegawai SESI I', 3,
    count(array_filter($sesi, static fn($s) => $s === SESI_1)));
cek_sama('sesi: 31 pegawai SESI II', 31,
    count(array_filter($sesi, static fn($s) => $s === SESI_2)));

hitung_semua($pdo);
$lap = validasi($pdo, '2026-11');
cek_sama('validasi: 1020 baris', 1020, $lap['jumlah_baris']);
cek_sama('validasi: terlambat 100%', 0, $lap['kolom']['menit_terlambat']->tidakCocok);
cek_sama('validasi: dihitung 100%', 0,
    $lap['kolom']['dihitung_terlambat_menit_flexi_working']->tidakCocok);
cek_sama('validasi: durasi 1 selisih data rusak', 1,
    $lap['kolom']['durasi_dihitung_jam']->tidakCocok);
cek_sama('validasi: tidak ada selisih di luar todo', 0,
    $lap['kolom']['durasi_dihitung_jam']->selisihDiluarTodo());
cek_sama('validasi: pulang cepat bersih', 0,
    $lap['kolom']['durasi_pulang_cepat']->tidakCocok);

// Keterangan tampilan
$rekap = ambil_rekap($pdo, '2026-11');
$peta = [];
foreach ($rekap as $r) {
    $peta[$r['NAMA'] . '|' . $r['TANGGAL']] = $r;
}
cek_sama('keterangan: DLLK kosong -> DL', 'DL', $peta['SOIMAN SST|2026-11-03']['MASUK']);
cek_sama('keterangan: DLLK sebagian -> jam + DL', '07:10',
    $peta['SOIMAN SST|2026-11-02']['MASUK']);
cek_sama('keterangan: DLLK sebagian keluar DL', 'DL',
    $peta['SOIMAN SST|2026-11-02']['KELUAR']);
cek_sama('keterangan: tanpa ijin jam tampil', '06:53',
    $peta['SOIMAN SST|2026-11-04']['MASUK']);
cek_sama('keterangan: KTL kosong dua-duanya -> DL', 'DL',
    $peta['SOFYAN SUHARDIONO S.P.|2026-11-10']['MASUK']);
cek_sama('keterangan: KTL keluar -> DL', 'DL',
    $peta['SOFYAN SUHARDIONO S.P.|2026-11-10']['KELUAR']);
cek_sama('keterangan: KTL-S sebagian keluar -> DL', 'DL',
    $peta['SOFYAN SUHARDIONO S.P.|2026-11-24']['KELUAR']);
cek_sama('keterangan: kerja kosong dua-duanya -> LA', 'LA',
    $peta['SOFYAN SUHARDIONO S.P.|2026-11-04']['MASUK']);
cek_sama('keterangan: kerja kosong dua-duanya keluar LA', 'LA',
    $peta['SOFYAN SUHARDIONO S.P.|2026-11-04']['KELUAR']);
cek_sama('keterangan: akhir pekan tetap kosong', '',
    $peta['SARPAN S.P.|2026-11-01']['MASUK']);
cek_sama('keterangan: keluar kosong tanpa ijin -> LA', 'LA',
    $peta['DEDI JUNAEDI|2026-11-05']['KELUAR']);
cek_sama('keterangan: masuk kosong tanpa ijin -> LA', 'LA',
    $peta['GISKA PUTRI ALISTA A.Md.|2026-11-10']['MASUK']);
cek_sama('keterangan: IJIN tetap teks persis CSV',
    'KTL - Mengikuti kaji tiru pengelolaan usaha bagi KTH di CDK Wilayah Malang',
    $peta['AKHMAD BISRI S.P.|2026-11-13']['IJIN']);
cek_sama('keterangan: LA dengan suket masuk kosong -> LA(Suket)', 'LA(Suket)',
    $peta['MUSTIKA WAHAMALATUL GINA|2026-11-02']['MASUK']);
cek_sama('keterangan: LA dengan suket keluar kosong -> LA(Suket)', 'LA(Suket)',
    $peta['MUHAMMAD SAUQI AL BANA|2026-11-06']['KELUAR']);

// ===================================================================
// 10. Parity terhadap acuan Python
// ===================================================================
if (is_file($REF)) {
    $ref = json_decode(file_get_contents($REF), true, 512, JSON_THROW_ON_ERROR);
    $pdoRef = dbMemori();
    impor_csv($pdoRef, $CONTOH);
    db_terapkan_pegawai_sesi_resmi($pdoRef);
    hitung_semua($pdoRef);

    $refHitung = [];
    foreach ($ref['hitung'] as $r) {
        $refHitung[$r['nip'] . '|' . $r['tgl']] = $r;
    }
    $kolomCek = ['menit_terlambat', 'toleransi_ganti', 'dihitung_terlambat',
        'durasi_dihitung_menit', 'durasi_pulang_cepat', 'sumber_durasi', 'catatan'];
    $beda = 0;
    $stmt = $pdoRef->query('SELECT * FROM absensi_hitung');
    foreach ($stmt as $r) {
        $kunci = $r['nip'] . '|' . $r['tgl'];
        $refBaris = $refHitung[$kunci] ?? null;
        if ($refBaris === null) {
            $beda++;
            continue;
        }
        foreach ($kolomCek as $kol) {
            $a = $refBaris[$kol] ?? null;
            $b = $r[$kol] ?? null;
            if ($a === null && $b === null) {
                continue;
            }
            if ((string) $a !== (string) $b) {
                $beda++;
            }
        }
    }
    cek_sama('parity: 0 perbedaan dengan Python (1020 baris)', 0, $beda);

    // Rekap dibandingkan per kunci NIP+tanggal, karena urutan tampil pegawai
    // kini dapat diatur pengguna (bukan lagi alfabetis/NIP).
    $rekapRef = $ref['rekap'];
    $rekapPhp = ambil_rekap($pdoRef, '2026-11');
    $petaRef = [];
    foreach ($rekapRef as $r) {
        $petaRef[$r['NIP'] . '|' . $r['TANGGAL']] = $r;
    }
    $bedaRekap = 0;
    foreach ($rekapPhp as $r) {
        $kunci = $r['NIP'] . '|' . $r['TANGGAL'];
        $refBaris = $petaRef[$kunci] ?? null;
        if ($refBaris === null) {
            $bedaRekap++;
            continue;
        }
        foreach (KOLOM_REKAP as $kol) {
            if ((string) ($refBaris[$kol] ?? '') !== (string) ($r[$kol] ?? '')) {
                $bedaRekap++;
            }
        }
    }
    cek_sama('parity: 0 perbedaan rekap', 0, $bedaRekap);
} else {
    echo "  (reference.json tidak ada, parity dilewati)\n";
}

// ===================================================================
// 11. Excel
// ===================================================================
$tmpXlsx = sys_get_temp_dir() . '/uji_rekap.xlsx';
if (is_file($tmpXlsx)) {
    unlink($tmpXlsx);
}
excel_buat_rekap($pdo, '2026-11', KOLOM_REKAP, $tmpXlsx);
cek('excel: berkas dibuat', is_file($tmpXlsx));
cek('excel: ukuran wajar', filesize($tmpXlsx) > 10000, filesize($tmpXlsx) . ' bytes');

$zip = new ZipArchive();
if ($zip->open($tmpXlsx) === true) {
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $shared = $zip->getFromName('xl/sharedStrings.xml');
    $zip->close();
    cek('excel: sheet1 ada', $sheet !== false);
    cek('excel: sharedStrings ada', $shared !== false);
    cek('excel: header di baris 5', $sheet !== false && str_contains($sheet, '<row r="5"'));
    cek('excel: memuat teks DL', $shared !== false && str_contains($shared, '>DL<'));
    cek('excel: IJIN tetap teks persis CSV', $shared !== false
        && str_contains($shared, 'KTL - Mengikuti kaji tiru pengelolaan usaha bagi KTH di CDK Wilayah Malang'));

    // --- Border & kerapian tabel ---
    // Setiap baris data WAJIB punya jumlah sel penuh dan semuanya ber-style
    // border (3/4 = blok putih, 6/7 = blok selang-seling, 5 = pemisah pegawai).
    // Baris pemisah pegawai (gaya 5) digabung satu baris penuh per pegawai.
    $kolomN = count(KOLOM_REKAP);
    preg_match_all('/<row r="(\d+)"([^>]*)>(.*?)<\/row>/s', (string) $sheet, $rows, PREG_SET_ORDER);
    preg_match_all('/<mergeCell ref="([^"]+)"/', (string) $sheet, $merges);
    $barisKurang = 0;
    $selTanpaBorder = 0;
    $barisTanpaTinggi = 0;
    $jumlahData = 0;
    $jumlahPemisah = 0;
    foreach ($rows as $row) {
        $r = (int) $row[1];
        if ($r < HEADER_ROW) {
            continue;
        }
        if (!str_contains($row[2], 'ht=')) {
            $barisTanpaTinggi++;
        }
        preg_match_all('/<c r="[A-Z]+\d+"([^>]*)/', $row[3], $sel, PREG_SET_ORDER);
        if ($r === HEADER_ROW) {
            cek_sama('excel: header punya sel lengkap', $kolomN, count($sel));
            continue;
        }
        $pemisah = isset($sel[0][1]) && str_contains($sel[0][1], 's="5"');
        if ($pemisah) {
            $jumlahPemisah++;
        } else {
            $jumlahData++;
        }
        if (count($sel) !== $kolomN) {
            $barisKurang++;
        }
        foreach ($sel as $s) {
            $attr = $s[1];
            if (!preg_match('/\ss="(\d+)"/', $attr, $sm)) {
                $selTanpaBorder++;
            } elseif (!in_array($sm[1], ['3', '4', '5', '6', '7'], true)) {
                $selTanpaBorder++;
            }
        }
    }
    cek_sama('excel: semua baris data punya sel lengkap', 0, $barisKurang);
    cek_sama('excel: tidak ada sel tanpa border', 0, $selTanpaBorder);
    cek_sama('excel: semua baris punya tinggi tetap', 0, $barisTanpaTinggi);
    cek_sama('excel: jumlah baris data', 1020, $jumlahData);
    cek_sama('excel: jumlah baris pemisah pegawai', 34, $jumlahPemisah);
    cek_sama('excel: merge sama dengan jumlah pegawai', 34, count($merges[1] ?? []));
    cek('excel: label pemisah memuat NIP',
        $shared !== false && substr_count((string) $shared, '—  NIP ') >= 34);
    cek('excel: baris data blok ganjil/genap bergaya 3/4 dan 6/7',
        str_contains((string) $sheet, 's="6"') && str_contains((string) $sheet, 's="7"'));
} else {
    cek('excel: bisa dibuka sebagai zip', false);
}
unlink($tmpXlsx);

// ===================================================================
// Ringkasan
// ===================================================================
ringkasan:
echo "\n";
if ($gagal === 0) {
    echo "OK  $lulus test lulus\n";
    exit(0);
}
echo "GAGAL  $lulus lulus, $gagal gagal\n\n";
foreach ($pesanGagal as $p) {
    echo "  - $p\n";
}
exit(1);
