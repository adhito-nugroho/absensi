<?php
/**
 * Test rekap disiplin.
 * Jalankan: php tests/php/test_disiplin.php
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
require $root . '/app/lib/db.php';
require $root . '/app/lib/importer.php';
require $root . '/app/lib/compute.php';
require $root . '/app/lib/disiplin.php';
require $root . '/app/lib/excel_disiplin.php';

$CONTOH = $root . '/data/absen_harian_2026-11.csv';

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

// Siapkan database sementara
$dbfile = sys_get_temp_dir() . '/uji_disiplin_' . getmypid() . '.db';
if (is_file($dbfile)) {
    unlink($dbfile);
}

// Berkas CSV mentah tidak disertakan di repository (data pribadi).
if (!is_file($CONTOH)) {
    echo "\n  (CSV contoh tidak ada, test disiplin dilewati)\n";
    echo "OK  0 test (dilewati)\n";
    exit(0);
}

$pdo = db_siapkan(db_connect($dbfile));
impor_csv($pdo, $CONTOH);
db_terapkan_pegawai_sesi_resmi($pdo);
hitung_semua($pdo);

$bulan = '2026-11';

// ---------------------------------------------------------------
// 1. Deteksi upacara otomatis
// ---------------------------------------------------------------
upacara_isi_otomatis($pdo, $bulan);
$up = upacara_muat($pdo, $bulan);
cek_sama('upacara: 2 tanggal terdeteksi', 2, count($up));
cek('upacara: 10 Nov ada', isset($up['2026-11-10']));
cek('upacara: 30 Nov ada', isset($up['2026-11-30']));
cek('upacara: 30 Nov memakai label mayoritas (KORPRI)',
    str_contains($up['2026-11-30']['keterangan'] ?? '', 'KORPRI'),
    $up['2026-11-30']['keterangan'] ?? '(tidak ada)');
cek('upacara: 10 Nov berlabel Hari Pahlawan',
    str_contains($up['2026-11-10']['keterangan'] ?? '', 'Pahlawan'));

$ganda = upacara_label_ganda($pdo, $bulan);
cek_sama('upacara: 1 tanggal berlabel ganda', 1, count($ganda));
cek_sama('upacara: tanggal ganda = 30 Nov', '2026-11-30', $ganda[0]['tgl'] ?? '');

// Tambah & hapus manual
upacara_set($pdo, '2026-11-17', 'Upacara manual', 'manual');
cek('upacara: tambah manual', isset(upacara_muat($pdo, $bulan)['2026-11-17']));
// Deteksi otomatis tidak boleh menimpa manual
upacara_isi_otomatis($pdo, $bulan);
cek('upacara: manual tidak ditimpa otomatis',
    (upacara_muat($pdo, $bulan)['2026-11-17']['sumber'] ?? '') === 'manual');
upacara_hapus($pdo, '2026-11-17');
cek('upacara: hapus', !isset(upacara_muat($pdo, $bulan)['2026-11-17']));

// ---------------------------------------------------------------
// 2. Nama hari & tanggal
// ---------------------------------------------------------------
cek_sama('nama_hari 2026-11-02', 'Senin', nama_hari('2026-11-02'));
cek_sama('nama_hari 2026-11-04', 'Rabu', nama_hari('2026-11-04'));
cek_sama('tanggal_dalam_bulan November', 30, count(tanggal_dalam_bulan('2026-11')));

// ---------------------------------------------------------------
// 3. Hitung disiplin
// ---------------------------------------------------------------
$baris = disiplin_hitung($pdo, $bulan);
$total = disiplin_total($baris);

cek_sama('disiplin: 34 pegawai', 34, count($baris));
// Lupa absen dihitung PER JAM yang tidak tercatat:
//   20 hari absen sebagian (1 jam hilang) = 20
//    9 hari kosong total (2 jam hilang)   = 18
//   total = 38
cek_sama('disiplin: total lupa absen = 38', 38, $total['lupa_absen']);
cek_sama('disiplin: tidak masuk selalu 0 (semua jadi lupa absen)', 0,
    $total['tidak_masuk']);
cek_sama('disiplin: total tidak apel = 18', 18, $total['tidak_apel']);
cek_sama('disiplin: total menit < 90 = 181 (dasar flexi)', 181, $total['menit_kurang90']);
cek_sama('disiplin: total hari cuti = 8 (akhir pekan tidak dihitung)', 8,
    $total['hari_cuti']);

// Rincian per pegawai untuk lupa absen
$per = [];
foreach ($baris as $b) {
    $per[$b['nama']] = $b;
}
// SOFYAN: 6 hari kosong total (x2 = 12) + 3 hari absen sebagian (x3) = 15
cek_sama('SOFYAN lupa absen = 15 (6x2 + 3x1)', 15,
    $per['SOFYAN SUHARDIONO S.P.']['lupa_absen']);
// SARPAN: 1 kosong total (x2) + 3 absen sebagian = 5
cek_sama('SARPAN lupa absen = 5 (1x2 + 3x1)', 5, $per['SARPAN S.P.']['lupa_absen']);
cek_sama('JUMAIDI menit < 90 = 103', 103, $per['JUMAIDI']['menit_kurang90']);
cek_sama('ADI MUHAMMAD menit < 90 = 5', 5,
    $per['ADI MUHAMMAD NURSYAHID']['menit_kurang90']);

// Jumlah hari yang punya lupa absen (bukan jumlah kali)
$hariLupa = 0;
foreach ($baris as $b) {
    $hariLupa += count($b['rincian_lupa'] ?? []);
}
cek_sama('disiplin: 29 hari punya lupa absen', 29, $hariLupa);
cek('disiplin: rincian lupa absen mencatat jumlah kali', (function () use ($per) {
    foreach ($per['SARPAN S.P.']['rincian_lupa'] as $r) {
        if ($r['kali'] === 2) {
            return true;
        }
    }
    return false;
})());

// Detail harian: kode ijin tampil mengikuti keterangan aturan (KTL -> DL).
$detailKtl = [];
foreach (disiplin_detail_harian($pdo, '196902021998031006', $bulan) as $r) {
    if (str_starts_with(trim((string) $r['ijin']), 'KTL')) {
        $detailKtl[] = $r;
    }
}
cek('detail: ada baris KTL', count($detailKtl) > 0);
cek_sama('detail: KTL tampil sebagai DL', 'DL - Diskusi kelompok di KTH Wana Menjuluk Lestari Ds. Sedayulawas Kec. Brondong Kab. Lamongan',
    $detailKtl[0]['ijin_tampil'] ?? '');
cek('detail: teks KTL asli tetap tersimpan', str_starts_with((string) ($detailKtl[0]['ijin'] ?? ''), 'KTL-'));

// Kode ijin tidak dihitung pelanggaran apel
$tanpaIjinApel = 0;
foreach ($baris as $b) {
    $tanpaIjinApel += $b['tidak_apel'];
}
cek('disiplin: apel tidak menghitung baris berijin', $tanpaIjinApel === 18,
    "dapat $tanpaIjinApel");

// Aturan bebas apel/senam (tanpa database).
cek('bebas_apel: DL dianggap ikut walau tanpa approve',
    bebas_apel('DLLK', '') === true);
cek('bebas_apel: DLDK setengah hari dianggap ikut',
    bebas_apel('DLDK-S', 'Not-Approve') === true);
cek('bebas_apel: LA (lupa absen dengan keterangan) dianggap ikut',
    bebas_apel('LA', 'Approve') === true);
cek('bebas_apel: cuti CM yang Not-Approve tetap dianggap ikut',
    bebas_apel('CM', 'Not-Approve') === true);
cek('bebas_apel: cuti CS dianggap ikut', bebas_apel('CS', 'Approve') === true);
cek('bebas_apel: ijin lain hanya bila disetujui',
    bebas_apel('KTL', 'Approve') === true && bebas_apel('KTL', 'Not-Approve') === false);
cek('bebas_apel: tanpa kode tidak bebas', bebas_apel('', 'Approve') === false);

// Hari upacara memakai jam masuk dari workcode upacara (mis. 06:00), bukan
// jam sesi biasa, sehingga datang setelah jam itu dianggap tidak ikut upacara.
$upacaraUji = ['2026-11-30'];
$kKategori = disiplin_kategori_harian([
    'tgl' => '2026-11-30', 'hari' => 'Senin', 'masuk' => '06:51', 'keluar' => '17:55',
    'ijin' => '', 'ijin_approve' => '', 'menit_terlambat' => 51,
    'durasi_pulang_cepat' => null,
], $upacaraUji);
cek_sama('upacara: masuk 06:51 (lewat jam 06:00) = tidak ikut upacara', 1,
    $kKategori['tidak_apel']);
$kKategori = disiplin_kategori_harian([
    'tgl' => '2026-11-30', 'hari' => 'Senin', 'masuk' => '05:59', 'keluar' => '17:55',
    'ijin' => '', 'ijin_approve' => '', 'menit_terlambat' => 0,
    'durasi_pulang_cepat' => null,
], $upacaraUji);
cek_sama('upacara: masuk sebelum 06:00 = ikut upacara', 0,
    $kKategori['tidak_apel']);
$kKategori = disiplin_kategori_harian([
    'tgl' => '2026-11-30', 'hari' => 'Senin', 'masuk' => '06:51', 'keluar' => '17:55',
    'ijin' => 'DLLK - dinas', 'ijin_approve' => 'Approve', 'menit_terlambat' => 51,
    'durasi_pulang_cepat' => null,
], $upacaraUji);
cek_sama('upacara: DL tetap ikut walau lewat jam', 0, $kKategori['tidak_apel']);

// ---------------------------------------------------------------
// 4. Upacara menambah hari apel
// ---------------------------------------------------------------
// 17 Nov (Selasa) bukan Senin/Rabu. Dengan upacara, hari itu ikut dihitung.
$sebelum = $total['tidak_apel'];
$pdo->prepare(
    "INSERT OR REPLACE INTO upacara_tanggal (tgl, keterangan, sumber) VALUES (?, ?, 'manual')"
)->execute(['2026-11-17', 'Upacara uji']);
$baru = disiplin_hitung($pdo, $bulan);
$totalBaru = disiplin_total($baru);
cek('disiplin: upacara menambah hari yang diperiksa',
    $totalBaru['tidak_apel'] >= $sebelum,
    "sebelum=$sebelum sesudah={$totalBaru['tidak_apel']}");
upacara_hapus($pdo, '2026-11-17');

// ---------------------------------------------------------------
// 5. Bobot & rupiah memengaruhi kolom Rp.
// ---------------------------------------------------------------
disiplin_setting_set($pdo, 'lupa_absen_rupiah', '50000');
$b2 = [];
foreach (disiplin_hitung($pdo, $bulan) as $x) {
    $b2[$x['nama']] = $x;
}
// SOFYAN lupa absen 15 kali x 50.000 = 750.000
cek_sama('bobot: rupiah lupa absen = kali x 50000',
    15 * 50000, $b2['SOFYAN SUHARDIONO S.P.']['lupa_absen_rupiah']);

disiplin_setting_set($pdo, 'lupa_absen_rupiah', '0');
$b3 = [];
foreach (disiplin_hitung($pdo, $bulan) as $x) {
    $b3[$x['nama']] = $x;
}
cek_sama('bobot: kembali 0', 0, $b3['SOFYAN SUHARDIONO S.P.']['lupa_absen_rupiah']);

// ---------------------------------------------------------------
// 6. Perilaku berakhlak manual
// ---------------------------------------------------------------
disiplin_simpan_berakhlak($pdo, '197001071998031009', $bulan, 'Sangat baik', 10, 250000);
$b4 = [];
foreach (disiplin_hitung($pdo, $bulan) as $x) {
    $b4[$x['nip']] = $x;
}
cek_sama('berakhlak: kriteria tersimpan', 'Sangat baik',
    $b4['197001071998031009']['berakhlak_kriteria']);
cek_sama('berakhlak: bobot tersimpan', 10.0,
    $b4['197001071998031009']['berakhlak_bobot']);
cek_sama('berakhlak: rupiah tersimpan', 250000,
    $b4['197001071998031009']['berakhlak_rupiah']);

// ---------------------------------------------------------------
// 9. Urutan tampil pegawai (dapat diatur pengguna)
// ---------------------------------------------------------------
$awal = db_pegawai_berurut($pdo);
cek_sama('urutan: 34 pegawai', 34, count($awal));

// Set urutan terbalik, lalu pastikan tersimpan
$nipTerbalik = array_reverse(array_column($awal, 'nip'));
db_simpan_urutan_pegawai($pdo, $nipTerbalik);
$sesudah = array_column(db_pegawai_berurut($pdo), 'nip');
cek_sama('urutan: tersimpan terbalik', $nipTerbalik, $sesudah);

// Pindahkan satu pegawai ke posisi 1
$target = $sesudah[10];
db_pindah_pegawai($pdo, $target, 1);
$setelahPindah = array_column(db_pegawai_berurut($pdo), 'nip');
cek_sama('urutan: pindah ke posisi 1', $target, $setelahPindah[0]);
cek_sama('urutan: jumlah tetap', 34, count($setelahPindah));
cek_sama('urutan: tidak ada duplikat', 34, count(array_unique($setelahPindah)));

// Pindah ke posisi terakhir
$target2 = $setelahPindah[0];
db_pindah_pegawai($pdo, $target2, 34);
$akhir = array_column(db_pegawai_berurut($pdo), 'nip');
cek_sama('urutan: pindah ke posisi terakhir', $target2, end($akhir));

// Posisi di luar batas dijepit, tidak error
db_pindah_pegawai($pdo, $target2, 999);
cek_sama('urutan: posisi melebihi batas tetap aman', 34,
    count(db_pegawai_berurut($pdo)));

// Urutan dipakai di rekap dan disiplin
db_simpan_urutan_pegawai($pdo, $nipTerbalik);
$rekapUrut = array_values(array_unique(array_column(ambil_rekap($pdo, $bulan), 'NIP')));
cek_sama('urutan: rekap mengikuti urutan', $nipTerbalik, $rekapUrut);
$disUrut = array_column(disiplin_hitung($pdo, $bulan), 'nip');
cek_sama('urutan: disiplin mengikuti urutan', $nipTerbalik, $disUrut);

// Pegawai tanpa urutan (0) ditaruh di akhir
$pdo->exec('UPDATE pegawai SET urutan = 0 WHERE nip = ' . $pdo->quote($nipTerbalik[0]));
$denganNol = array_column(db_pegawai_berurut($pdo), 'nip');
cek_sama('urutan: yang 0 ditaruh paling akhir', $nipTerbalik[0], end($denganNol));

// Kembalikan urutan normal untuk test berikutnya
db_simpan_urutan_pegawai($pdo, array_column($awal, 'nip'));

// Urutan awal hanya mengisi bila belum ada urutan yang diatur.
$dbfileUrut = $dbfile . '.urut';
if (is_file($dbfileUrut)) {
    unlink($dbfileUrut);
}
$pdoUrut = db_siapkan(db_connect($dbfileUrut));
impor_csv($pdoUrut, $CONTOH);
cek_sama('urutan awal: semua 34 pegawai terisi', 34, db_terapkan_urutan_awal($pdoUrut));
$daftarAwal = array_column(db_pegawai_berurut($pdoUrut), 'nip');
cek_sama('urutan awal: pertama ENDANG', '197603282000032003', $daftarAwal[0]);
cek_sama('urutan awal: terakhir MUHIMATUN (P3K)', '199505092022212001',
    $daftarAwal[count($daftarAwal) - 1]);
db_simpan_urutan_pegawai($pdoUrut, array_reverse($daftarAwal));
cek_sama('urutan awal: susunan manual tidak tertimpa', 0, db_terapkan_urutan_awal($pdoUrut));
$pdoUrut = null;
@unlink($dbfileUrut);

// ---------------------------------------------------------------
// 10. Excel disiplin
// ---------------------------------------------------------------
$xlsx = sys_get_temp_dir() . '/uji_disiplin.xlsx';
if (is_file($xlsx)) {
    unlink($xlsx);
}
disiplin_buat_xlsx($pdo, $bulan, $xlsx);
cek('excel: berkas dibuat', is_file($xlsx));

$zip = new ZipArchive();
if ($zip->open($xlsx) === true) {
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $shared = $zip->getFromName('xl/sharedStrings.xml');
    $zip->close();

    cek('excel: header grup ada', str_contains($shared, 'Tidak Apel/Upacara/Senam'));
    cek('excel: kolom Cuti Tahunan ada', str_contains($shared, 'cuti melahirkan'));
    cek('excel: kolom Perilaku Berakhlak ada', str_contains($shared, 'Perilaku Berakhlak'));
    cek('excel: merge cell ada', str_contains($sheet, '<mergeCells'));
    cek('excel: baris TOTAL ada', str_contains($shared, '>TOTAL<'));

    // Semua sel di area TABEL (mulai baris header 4) harus ber-style bergaris.
    preg_match_all('/<row r="(\d+)"[^>]*>(.*?)<\/row>/s', $sheet, $rows, PREG_SET_ORDER);
    $tanpaStyle = 0;
    foreach ($rows as $row) {
        if ((int) $row[1] < 4) {
            continue; // baris judul (RINCIAN.../PERIODE) di luar tabel
        }
        preg_match_all('/<c r="[A-Z]+\d+"([^>]*)/', $row[2], $sel, PREG_SET_ORDER);
        foreach ($sel as $s) {
            if (!preg_match('/\ss="[1-4]"/', $s[1])) {
                $tanpaStyle++;
            }
        }
    }
    cek_sama('excel: semua sel tabel ber-style', 0, $tanpaStyle);
} else {
    cek('excel: bisa dibuka', false);
}
unlink($xlsx);

// ---------------------------------------------------------------
// 8. Kebal terhadap data kosong
// ---------------------------------------------------------------
$pdoKosong = db_siapkan(db_connect($dbfile . '.kosong'));
$hasilKosong = disiplin_hitung($pdoKosong, $bulan);
cek_sama('kosong: tidak ada pegawai', 0, count($hasilKosong));
cek_sama('kosong: total nol', 0, disiplin_total($hasilKosong)['tidak_masuk']);

// Lepas koneksi sebelum menghapus berkas (Windows mengunci file yang terbuka).
$pdoKosong = null;
$pdo = null;
gc_collect_cycles();
@unlink($dbfile . '.kosong');
@unlink($dbfile);

echo "\n";
if ($gagal === 0) {
    echo "OK  $lulus test lulus\n";
    exit(0);
}
echo "GAGAL  $lulus lulus, $gagal gagal\n\n";
foreach ($pesan as $p) {
    echo "  - $p\n";
}
exit(1);
