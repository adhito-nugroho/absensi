<?php
/**
 * Snapshot angka tabel Rekap Disiplin + konsistensi drawer detail harian.
 *
 * Fixture dibuat dari logika perhitungan SEBELUM perubahan UI P1. Test ini
 * memastikan angka per pegawai dan total bulanan tidak berubah.
 *
 * Jalankan: php tests/php/test_disiplin_snapshot.php
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
require $root . '/app/lib/db.php';
require $root . '/app/lib/importer.php';
require $root . '/app/lib/compute.php';
require $root . '/app/lib/disiplin.php';

$CONTOH = $root . '/data/absen_harian_2026-11.csv';
$FIXTURE = $root . '/tests/fixtures/disiplin_snapshot.json';

if (!is_file($CONTOH)) {
    echo "\n  (CSV contoh tidak ada, snapshot disiplin dilewati)\n";
    echo "OK  0 test (dilewati)\n";
    exit(0);
}
if (!is_file($FIXTURE)) {
    echo "GAGAL  fixture tidak ditemukan: $FIXTURE\n";
    exit(1);
}

$lulus = 0;
$gagal = 0;
$pesan = [];

function cek(string $nama, bool $ok, string $detail = ''): void
{
    global $lulus, $gagal, $pesan;
    if ($ok) {
        $lulus++;
        return;
    }
    $gagal++;
    $pesan[] = $detail === '' ? $nama : "$nama -- $detail";
}

function cek_sama(string $nama, $harap, $dapat): void
{
    cek($nama, $harap === $dapat,
        'harap=' . var_export($harap, true) . ' dapat=' . var_export($dapat, true));
}

$dbfile = sys_get_temp_dir() . '/uji_snapshot_' . getmypid() . '.db';
if (is_file($dbfile)) {
    unlink($dbfile);
}

$pdo = db_siapkan(db_connect($dbfile));
impor_csv($pdo, $CONTOH);
db_terapkan_pegawai_sesi_resmi($pdo);
hitung_semua($pdo);

$fixture = json_decode((string) file_get_contents($FIXTURE), true);
$bulan = (string) ($fixture['bulan'] ?? '2026-11');
upacara_isi_otomatis($pdo, $bulan);

$jenis = [];
foreach ($pdo->query("SELECT nip, jenis FROM pegawai WHERE jenis != ''") as $r) {
    $jenis[$r['nip']] = $r['jenis'];
}

$baris = disiplin_hitung($pdo, $bulan);
$per = [];
foreach ($baris as $b) {
    $per[$b['nip']] = $b;
}

// ---------------------------------------------------------------
// 1. Snapshot per pegawai
// ---------------------------------------------------------------
$snap = [];
foreach ($baris as $b) {
    $snap[] = [
        'nip' => $b['nip'],
        'nama' => $b['nama'],
        'jenis' => $jenis[$b['nip']] ?? '',
        'tidak_masuk' => (int) $b['tidak_masuk'],
        'lupa_absen' => (int) $b['lupa_absen'],
        'tidak_apel' => (int) $b['tidak_apel'],
        'hari_ge90' => (int) $b['hari_ge90'],
        'hari_kurang90' => (int) $b['hari_kurang90'],
        'menit_kurang90' => (int) $b['menit_kurang90'],
        'hari_cuti' => (int) $b['hari_cuti'],
    ];
}
usort($snap, static fn($a, $b) => strcmp($a['nip'], $b['nip']));

$harap = $fixture['baris'] ?? [];
cek_sama('snapshot: jumlah pegawai', (int) ($fixture['jumlah_pegawai'] ?? -1), count($snap));
cek_sama('snapshot: hash seluruh angka', (string) ($fixture['sha256'] ?? ''),
    hash('sha256', json_encode($snap, JSON_UNESCAPED_UNICODE)));

$kunciAngka = [
    'jenis', 'tidak_masuk', 'lupa_absen', 'tidak_apel', 'hari_ge90',
    'hari_kurang90', 'menit_kurang90', 'hari_cuti',
];
$petaHarap = [];
foreach ($harap as $h) {
    $petaHarap[$h['nip']] = $h;
}
foreach ($snap as $s) {
    $h = $petaHarap[$s['nip']] ?? null;
    cek('snapshot: pegawai ada di fixture ' . $s['nip'], $h !== null);
    if ($h === null) {
        continue;
    }
    foreach ($kunciAngka as $k) {
        cek_sama('snapshot: ' . $s['nama'] . ' ' . $k, $h[$k], $s[$k]);
    }
}

// ---------------------------------------------------------------
// 2. Total bulanan
// ---------------------------------------------------------------
$total = disiplin_total($baris);
foreach ($fixture['total'] ?? [] as $k => $v) {
    cek_sama('snapshot: total ' . $k, (int) $v, (int) ($total[$k] ?? -1));
}

// ---------------------------------------------------------------
// 3. Drawer detail harian konsisten dengan angka bulanan
// ---------------------------------------------------------------
$jumlahBarisDetail = 0;
$adaSiang = false;
$adaStatusIjin = false;
foreach ($baris as $b) {
    $detail = disiplin_detail_harian($pdo, $b['nip'], $bulan);
    $jumlahBarisDetail += count($detail);

    $d = [
        'tidak_masuk' => 0, 'lupa_absen' => 0, 'tidak_apel' => 0,
        'telat90' => 0, 'telat_kurang90' => 0, 'cuti' => 0, 'hari_kurang90' => 0,
    ];
    foreach ($detail as $r) {
        $k = $r['kategori'] ?? [];
        $d['tidak_masuk'] += (int) ($k['tidak_masuk'] ?? 0);
        $d['lupa_absen'] += (int) ($k['lupa_absen'] ?? 0);
        $d['tidak_apel'] += (int) ($k['tidak_apel'] ?? 0);
        $d['telat90'] += (int) ($k['telat90'] ?? 0);
        $d['telat_kurang90'] += (int) ($k['telat_kurang90'] ?? 0);
        $d['cuti'] += (int) ($k['cuti'] ?? 0);
        if ((int) ($k['telat_kurang90'] ?? 0) > 0) {
            $d['hari_kurang90']++;
        }
        if (($r['siang'] ?? '') !== '') {
            $adaSiang = true;
        }
        if (($r['ijin_approve'] ?? '') !== '') {
            $adaStatusIjin = true;
        }
    }

    cek_sama('detail: ' . $b['nama'] . ' tidak_masuk', (int) $b['tidak_masuk'], $d['tidak_masuk']);
    cek_sama('detail: ' . $b['nama'] . ' lupa_absen', (int) $b['lupa_absen'], $d['lupa_absen']);
    cek_sama('detail: ' . $b['nama'] . ' tidak_apel', (int) $b['tidak_apel'], $d['tidak_apel']);
    cek_sama('detail: ' . $b['nama'] . ' hari_ge90', (int) $b['hari_ge90'], $d['telat90']);
    cek_sama('detail: ' . $b['nama'] . ' menit_kurang90', (int) $b['menit_kurang90'], $d['telat_kurang90']);
    cek_sama('detail: ' . $b['nama'] . ' hari_kurang90', (int) $b['hari_kurang90'], $d['hari_kurang90']);
    cek_sama('detail: ' . $b['nama'] . ' hari_cuti', (int) $b['hari_cuti'], $d['cuti']);
}

cek('detail: jumlah baris harian = jumlah baris absensi', $jumlahBarisDetail === 1020,
    'dapat=' . $jumlahBarisDetail);
cek('detail: kolom siang berisi data', $adaSiang);
cek('detail: status ijin berisi data', $adaStatusIjin);

$pdo = null;
@unlink($dbfile);

echo "\n";
if ($gagal === 0) {
    echo "OK  $lulus test lulus\n";
    exit(0);
}
echo "GAGAL  $lulus lulus, $gagal gagal\n\n";
foreach (array_slice($pesan, 0, 40) as $p) {
    echo "  - $p\n";
}
if (count($pesan) > 40) {
    echo '  ... dan ' . (count($pesan) - 40) . " kegagalan lain\n";
}
exit(1);
