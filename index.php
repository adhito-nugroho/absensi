<?php
/**
 * Titik masuk tunggal aplikasi (PHP native procedural).
 *
 * Routing sederhana berbasis parameter ?r=... supaya tidak butuh
 * konfigurasi rewrite Apache.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/lib/db.php';
require_once __DIR__ . '/app/lib/importer.php';
require_once __DIR__ . '/app/lib/compute.php';
require_once __DIR__ . '/app/lib/validate.php';
require_once __DIR__ . '/app/lib/rekap.php';
require_once __DIR__ . '/app/lib/excel.php';
require_once __DIR__ . '/app/lib/view.php';
require_once __DIR__ . '/app/lib/disiplin.php';
require_once __DIR__ . '/app/lib/excel_disiplin.php';

$rute = bersih($_GET['r'] ?? '');
if ($rute === '') {
    $rute = 'beranda';
}

try {
    $pdo = db_siapkan(db_connect());
} catch (Throwable $e) {
    http_response_code(500);
    echo '<h1>Gagal membuka database</h1><pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
    exit;
}

try {
    switch ($rute) {
        case 'beranda':
            route_beranda($pdo);
            break;
        case 'unggah':
            route_unggah($pdo);
            break;
        case 'rekap':
            route_rekap($pdo);
            break;
        case 'rekap_xlsx':
            route_rekap_xlsx($pdo);
            break;
        case 'validasi':
            route_validasi($pdo);
            break;
        case 'jadwal':
            route_jadwal($pdo);
            break;
        case 'pegawai':
            route_pegawai($pdo);
            break;
        case 'ijin':
            route_ijin($pdo);
            break;
        case 'konfigurasi':
            route_konfigurasi($pdo);
            break;
        case 'disiplin':
            route_disiplin($pdo);
            break;
        case 'disiplin_xlsx':
            route_disiplin_xlsx($pdo);
            break;
        case 'disiplin_setting':
            route_disiplin_setting($pdo);
            break;
        case 'disiplin_detail':
            route_disiplin_detail($pdo);
            break;
        default:
            http_response_code(404);
            view('galat', ['judul' => 'Halaman tidak ditemukan', 'pesan' => "Rute '$rute' tidak ada."]);
    }
} catch (Throwable $e) {
    http_response_code(500);
    view('galat', [
        'judul' => 'Terjadi kesalahan',
        'pesan' => $e->getMessage(),
    ]);
}

// ------------------------------------------------------------------
// Rute
// ------------------------------------------------------------------

function route_beranda(PDO $pdo): void
{
    $stat = [
        'mentah' => (int) $pdo->query('SELECT COUNT(*) FROM absensi_mentah')->fetchColumn(),
        'hitung' => (int) $pdo->query('SELECT COUNT(*) FROM absensi_hitung')->fetchColumn(),
        'pegawai' => (int) $pdo->query('SELECT COUNT(*) FROM pegawai')->fetchColumn(),
        'tanggal' => (int) $pdo->query('SELECT COUNT(DISTINCT tgl) FROM absensi_mentah')->fetchColumn(),
    ];
    $bulan = $pdo->query('SELECT DISTINCT substr(tgl, 1, 7) AS b FROM absensi_mentah ORDER BY b')
        ->fetchAll(PDO::FETCH_COLUMN);
    $berkas = $pdo->query(
        "SELECT berkas, COUNT(*) AS baris, MAX(diimpor_pada) AS terakhir "
        . "FROM absensi_mentah WHERE berkas != '' "
        . 'GROUP BY berkas ORDER BY terakhir DESC, berkas'
    )->fetchAll();
    $ringkasanBulan = $pdo->query(
        'SELECT substr(tgl, 1, 7) AS bulan, COUNT(*) AS baris, '
        . 'COUNT(DISTINCT nip) AS pegawai, COUNT(DISTINCT tgl) AS hari '
        . 'FROM absensi_mentah GROUP BY bulan ORDER BY bulan'
    )->fetchAll();

    view('beranda', [
        'judul' => 'Beranda',
        'aktif' => 'beranda',
        'stat' => $stat,
        'bulan' => $bulan,
        'berkas' => $berkas,
        'ringkasan_bulan' => $ringkasanBulan,
    ]);
}

function route_unggah(PDO $pdo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('beranda');
    }
    $file = $_FILES['csv'] ?? null;
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        flash('galat', 'Pilih berkas CSV terlebih dahulu.');
        redirect('beranda');
    }
    $nama = basename((string) $file['name']);
    if (strtolower(pathinfo($nama, PATHINFO_EXTENSION)) !== 'csv') {
        flash('galat', 'Hanya berkas .csv yang didukung. Berkas .xls harian tidak dibaca '
            . "(xlrd gagal 'Workbook corruption').");
        redirect('beranda');
    }

    $dir = dirname(__DIR__) . '/data/unggahan';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $tujuan = $dir . '/' . $nama;
    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
        flash('galat', 'Gagal menyimpan berkas unggahan.');
        redirect('beranda');
    }

    try {
        $info = impor_csv($pdo, $tujuan);
        db_terapkan_pegawai_sesi_resmi($pdo);
        hitung_semua($pdo);
        flash('sukses', sprintf(
            'Impor berhasil: %d baris valid, %d pegawai, encoding %s. '
            . '(%d baru, %d diperbarui)',
            $info['baris_valid'], $info['pegawai'], $info['encoding'],
            $info['baris_baru'], $info['baris_diperbarui']
        ));
    } catch (Throwable $e) {
        flash('galat', 'Gagal memproses berkas: ' . $e->getMessage());
    }
    redirect('beranda');
}

function route_rekap(PDO $pdo): void
{
    $bulan = bersih($_GET['bulan'] ?? '');
    $bulanTersedia = $pdo->query('SELECT DISTINCT substr(tgl, 1, 7) AS b FROM absensi_mentah ORDER BY b')
        ->fetchAll(PDO::FETCH_COLUMN);
    if ($bulan === '') {
        $bulan = $bulanTersedia ? end($bulanTersedia) : '';
    }
    $baris = $bulan !== '' ? ambil_rekap($pdo, $bulan) : [];

    view('rekap', [
        'judul' => 'Rekap Bulanan',
        'aktif' => 'rekap',
        'bulan' => $bulan,
        'bulan_tersedia' => $bulanTersedia,
        'baris' => $baris,
        'kolom' => KOLOM_REKAP,
    ]);
}

function route_rekap_xlsx(PDO $pdo): void
{
    $bulan = bersih($_GET['bulan'] ?? '');
    if ($bulan === '') {
        flash('galat', 'Pilih bulan terlebih dahulu.');
        redirect('rekap');
    }
    excel_kirim_rekap($pdo, $bulan, KOLOM_REKAP);
}

function route_validasi(PDO $pdo): void
{
    $bulan = bersih($_GET['bulan'] ?? '');
    $hitung = (int) $pdo->query('SELECT COUNT(*) FROM absensi_hitung')->fetchColumn();
    if ($hitung === 0) {
        flash('galat', 'Belum ada data. Unggah CSV terlebih dahulu.');
        redirect('beranda');
    }

    $lap = validasi($pdo, $bulan !== '' ? $bulan : null);
    $bulanTersedia = $pdo->query(
        'SELECT DISTINCT substr(tgl, 1, 7) AS b FROM absensi_mentah ORDER BY b'
    )->fetchAll(PDO::FETCH_COLUMN);

    $daftar = [];
    $toleransi = [];
    $todo = [];
    $rusak = [];
    foreach ($lap['kolom'] as $k) {
        foreach ($k->contoh as $item) {
            if (($item['todo'] ?? '') === 'DATA_RUSAK_sumber') {
                $rusak[] = $item;
            } elseif (($item['todo'] ?? '') !== '') {
                $todo[] = $item;
            } elseif (!empty($item['dalam_toleransi'])) {
                $toleransi[] = $item;
            } else {
                $daftar[] = $item;
            }
        }
    }

    $totalDiluar = 0;
    foreach ($lap['kolom'] as $k) {
        $totalDiluar += $k->selisihDiluarTodo();
    }

    view('validasi', [
        'judul' => 'Validasi Data',
        'aktif' => 'validasi',
        'laporan' => $lap,
        'bulan' => $bulan,
        'bulan_tersedia' => $bulanTersedia,
        'daftar' => $daftar,
        'toleransi' => $toleransi,
        'todo' => $todo,
        'rusak' => $rusak,
        'total_diluar' => $totalDiluar,
        'toleransi_menit' => TOLERANSI_DURASI_MENIT,
    ]);
}

function route_jadwal(PDO $pdo): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $diubah = 0;
        $galat = null;
        foreach ($_POST as $kunci => $nilai) {
            if (!str_starts_with((string) $kunci, 'mulai_')) {
                continue;
            }
            $idx = substr($kunci, strlen('mulai_'));
            $sesi = bersih($_POST["sesi_$idx"] ?? '');
            $grup = bersih($_POST["grup_$idx"] ?? '');
            $mulai = bersih($_POST["mulai_$idx"] ?? '');
            $selesai = bersih($_POST["selesai_$idx"] ?? '');
            if (parse_waktu($mulai) === null || parse_waktu($selesai) === null) {
                $galat = "Jam tidak valid untuk $sesi/$grup: '$mulai'-'$selesai'. "
                    . 'Gunakan format HH:MM atau HH:MM:SS.';
                break;
            }
            $stmt = $pdo->prepare(
                'UPDATE sesi_jadwal SET jam_mulai = ?, jam_selesai = ?, dikonfirmasi = 1 '
                . 'WHERE sesi = ? AND grup_hari = ?'
            );
            $stmt->execute([$mulai, $selesai, $sesi, $grup]);
            $diubah++;
        }
        if ($galat !== null) {
            flash('galat', $galat);
        } else {
            if ($diubah > 0) {
                hitung_semua($pdo);
            }
            flash('sukses', "Jadwal disimpan ($diubah baris) dan rekap dihitung ulang.");
        }
        redirect('jadwal');
    }

    view('jadwal', [
        'judul' => 'Jadwal Sesi',
        'aktif' => 'jadwal',
        'baris' => $pdo->query(
            'SELECT sesi, grup_hari, jam_mulai, jam_selesai, dikonfirmasi FROM sesi_jadwal '
            . 'ORDER BY sesi, grup_hari'
        )->fetchAll(),
        'pembanding' => $pdo->query(
            'SELECT sesi, grup_hari, jam_mulai, jam_selesai, jumlah_baris '
            . 'FROM sesi_jadwal_pembanding ORDER BY sesi, grup_hari'
        )->fetchAll(),
    ]);
}

function route_pegawai(PDO $pdo): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $aksi = bersih($_POST['aksi'] ?? '');

        // Pindahkan pegawai ke posisi tertentu (naik/turun/ke nomor).
        if ($aksi === 'pindah') {
            $nip = bersih($_POST['nip'] ?? '');
            $posisi = (int) ($_POST['posisi'] ?? 0);
            if ($nip !== '' && $posisi > 0) {
                db_pindah_pegawai($pdo, $nip, $posisi);
                flash('sukses', 'Urutan pegawai diperbarui.');
            }
            redirect('pegawai');
        }

        // Simpan seluruh urutan sekaligus (mis. dari daftar teks).
        if ($aksi === 'simpan_urutan') {
            $daftar = [];
            foreach ($_POST['urutan_nip'] ?? [] as $nip) {
                $daftar[] = bersih($nip);
            }
            $n = db_simpan_urutan_pegawai($pdo, $daftar);
            flash('sukses', "Urutan pegawai disimpan ($n pegawai).");
            redirect('pegawai');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO pegawai_sesi (nip, sesi, sumber, dikonfirmasi) '
            . "VALUES (?, ?, 'disunting_pengguna', 1) "
            . 'ON CONFLICT(nip) DO UPDATE SET sesi = excluded.sesi, '
            . 'sumber = excluded.sumber, dikonfirmasi = 1'
        );
        $diubah = 0;
        foreach ($_POST as $kunci => $nilai) {
            if (!str_starts_with((string) $kunci, 'sesi_')) {
                continue;
            }
            $nip = substr($kunci, strlen('sesi_'));
            $sesi = bersih($nilai);
            if ($sesi !== SESI_1 && $sesi !== SESI_2) {
                continue;
            }
            $stmt->execute([$nip, $sesi]);
            $diubah++;
        }
        if ($diubah > 0) {
            hitung_semua($pdo);
        }
        flash('sukses', "Sesi pegawai disimpan ($diubah pegawai).");
        redirect('pegawai');
    }

    view('pegawai', [
        'judul' => 'Pegawai & Sesi',
        'aktif' => 'pegawai',
        'baris' => $pdo->query(
            'SELECT p.nip, p.nama, p.unit_kerja, p.urutan, ps.sesi, ps.sumber, ps.dikonfirmasi '
            . 'FROM pegawai p LEFT JOIN pegawai_sesi ps ON ps.nip = p.nip '
            . 'ORDER BY CASE WHEN p.urutan = 0 THEN 1 ELSE 0 END, p.urutan, p.nama'
        )->fetchAll(),
    ]);
}

function route_ijin(PDO $pdo): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $galat = null;
        $stmt = $pdo->prepare(
            'UPDATE ijin_aturan_durasi SET menit = ?, syarat = ?, arti = ?, '
            . 'keterangan = ?, dikonfirmasi = 1 WHERE kode = ?'
        );
        foreach ($_POST['kode'] ?? [] as $kode) {
            $kode = bersih($kode);
            $menit = bersih($_POST["menit_$kode"] ?? '');
            $syarat = bersih($_POST["syarat_$kode"] ?? '');
            if (!preg_match('/^-?\d+$/', $menit)) {
                $galat = "Durasi untuk $kode harus angka menit.";
                break;
            }
            try {
                syarat_terpenuhi($syarat, null, null);
            } catch (Throwable $e) {
                $galat = $e->getMessage();
                break;
            }
            $stmt->execute([
                (int) $menit,
                $syarat,
                bersih($_POST["arti_$kode"] ?? ''),
                bersih($_POST["keterangan_$kode"] ?? ''),
                $kode,
            ]);
        }

        $kodeBaru = bersih($_POST['kode_baru'] ?? '');
        if ($galat === null && $kodeBaru !== '') {
            $menitBaru = bersih($_POST['menit_baru'] ?? '');
            if (!preg_match('/^-?\d+$/', $menitBaru)) {
                $galat = 'Durasi kode baru harus angka menit.';
            } else {
                $stmtBaru = $pdo->prepare(
                    'INSERT INTO ijin_aturan_durasi '
                    . '(kode, arti, menit, syarat, dikonfirmasi, catatan, keterangan) '
                    . "VALUES (?, ?, ?, ?, 1, 'Ditambahkan lewat antarmuka', ?) "
                    . 'ON CONFLICT(kode) DO UPDATE SET menit = excluded.menit, '
                    . 'syarat = excluded.syarat, arti = excluded.arti, '
                    . 'keterangan = excluded.keterangan, dikonfirmasi = 1'
                );
                $stmtBaru->execute([
                    $kodeBaru,
                    bersih($_POST['arti_baru'] ?? ''),
                    (int) $menitBaru,
                    bersih($_POST['syarat_baru'] ?? SYARAT_SELALU),
                    bersih($_POST['keterangan_baru'] ?? ''),
                ]);
            }
        }

        if ($galat !== null) {
            flash('galat', $galat);
        } else {
            hitung_semua($pdo);
            flash('sukses', 'Aturan ijin disimpan dan rekap dihitung ulang.');
        }
        redirect('ijin');
    }

    $baris = $pdo->query(
        'SELECT kode, arti, menit, syarat, dikonfirmasi, catatan, keterangan '
        . 'FROM ijin_aturan_durasi ORDER BY kode'
    )->fetchAll();
    $dikenal = [];
    foreach ($baris as $b) {
        $dikenal[$b['kode']] = true;
    }
    $belum = [];
    foreach ($pdo->query("SELECT DISTINCT ijin FROM absensi_mentah WHERE ijin != ''") as $r) {
        $kode = kode_ijin($r['ijin']);
        if ($kode !== '' && !isset($dikenal[$kode])) {
            $belum[$kode] = true;
        }
    }
    $belum = array_keys($belum);
    sort($belum);

    view('ijin', [
        'judul' => 'Aturan Ijin',
        'aktif' => 'ijin',
        'baris' => $baris,
        'belum' => $belum,
    ]);
}

function route_disiplin(PDO $pdo): void
{
    $bulanTersedia = $pdo->query(
        'SELECT DISTINCT substr(tgl, 1, 7) AS b FROM absensi_mentah ORDER BY b'
    )->fetchAll(PDO::FETCH_COLUMN);
    $bulan = bersih($_GET['bulan'] ?? '');
    if ($bulan === '') {
        $bulan = $bulanTersedia ? end($bulanTersedia) : date('Y-m');
    }

    // Filter jenis kepegawaian (hanya untuk tampilan, tidak memengaruhi rumus).
    // Nilai mengikuti data: PNS, PPPK, PPPK PW.
    $jenisOpsi = [
        '' => 'Semua',
        'PNS' => 'PNS saja',
        'PPPK' => 'PPPK',
        'PPPK PW' => 'PPPK PW',
    ];
    $jenisFilter = bersih($_GET['jenis'] ?? '');
    if (!array_key_exists($jenisFilter, $jenisOpsi)) {
        $jenisFilter = '';
    }

    // Muat jenis dari tabel pegawai; data mentah dipakai sebagai cadangan
    // bila ada NIP yang belum tercatat di tabel pegawai.
    $peta_jenis = [];
    foreach ($pdo->query("SELECT nip, jenis FROM pegawai WHERE jenis != ''") as $r) {
        $peta_jenis[$r['nip']] = $r['jenis'];
    }
    foreach ($pdo->query(
        "SELECT nip, MAX(jenis) AS jenis FROM absensi_mentah WHERE jenis != '' GROUP BY nip"
    ) as $r) {
        if (($peta_jenis[$r['nip']] ?? '') === '') {
            $peta_jenis[$r['nip']] = $r['jenis'];
        }
    }

    $baris = disiplin_hitung($pdo, $bulan);

    // Tambahkan kolom jenis ke tiap baris hasil hitung.
    foreach ($baris as &$b) {
        $b['jenis'] = $peta_jenis[$b['nip']] ?? '';
    }
    unset($b);

    // Terapkan filter setelah hitung — angka tidak berubah.
    if ($jenisFilter !== '') {
        $baris = array_values(array_filter(
            $baris,
            static fn($b) => $b['jenis'] === $jenisFilter
        ));
    }

    $setting = disiplin_setting_muat($pdo);

    // Flag apakah semua nilai rupiah masih 0 (belum diisi).
    $semuaRupiahNol = true;
    foreach (DISIPLIN_SETTING_AWAL as $kunci => [$default, $_ket]) {
        if (str_ends_with($kunci, '_rupiah') && (int) ($setting[$kunci] ?? 0) !== 0) {
            $semuaRupiahNol = false;
            break;
        }
    }

    // Muat info berkas impor terakhir untuk header.
    $berkasImpor = $pdo->prepare(
        "SELECT berkas, MAX(diimpor_pada) AS terakhir FROM absensi_mentah
         WHERE berkas != '' AND substr(tgl,1,7) = ? GROUP BY berkas
         ORDER BY terakhir DESC LIMIT 1"
    );
    $berkasImpor->execute([$bulan]);
    $infoImpor = $berkasImpor->fetch() ?: null;

    view('disiplin', [
        'judul' => 'Rekap Disiplin',
        'aktif' => 'disiplin',
        'bulan' => $bulan,
        'bulan_tersedia' => $bulanTersedia,
        'baris' => $baris,
        'total' => disiplin_total($baris),
        'semuaRupiahNol' => $semuaRupiahNol,
        'jenis_opsi' => $jenisOpsi,
        'jenis_filter' => $jenisFilter,
        'info_impor' => $infoImpor,
    ]);
}

function route_disiplin_setting(PDO $pdo): void
{
    $bulanTersedia = $pdo->query(
        'SELECT DISTINCT substr(tgl, 1, 7) AS b FROM absensi_mentah ORDER BY b'
    )->fetchAll(PDO::FETCH_COLUMN);
    $bulan = bersih($_POST['bulan'] ?? $_GET['bulan'] ?? '');
    if ($bulan === '') {
        $bulan = $bulanTersedia ? end($bulanTersedia) : date('Y-m');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $aksi = bersih($_POST['aksi'] ?? '');

        if ($aksi === 'simpan_bobot') {
            foreach (array_keys(DISIPLIN_SETTING_AWAL) as $kunci) {
                $nilai = bersih($_POST["nilai_$kunci"] ?? '');
                if (!preg_match('/^-?\d+(\.[0-9]+)?$/', $nilai)) {
                    flash('galat', "Nilai untuk $kunci harus angka.");
                    redirect('disiplin_setting', ['bulan' => $bulan]);
                }
                disiplin_setting_set($pdo, $kunci, $nilai);
            }
            flash('sukses', 'Bobot & rupiah disimpan.');
            redirect('disiplin_setting', ['bulan' => $bulan]);
        }

        if ($aksi === 'simpan_berakhlak') {
            foreach ($_POST['nip'] ?? [] as $nip) {
                $nip = bersih($nip);
                $kriteria = bersih($_POST["kriteria_$nip"] ?? '');
                $bobot = bersih($_POST["bobot_$nip"] ?? '0');
                $rupiah = bersih($_POST["rupiah_$nip"] ?? '0');
                if (!preg_match('/^-?\d+(\.\d+)?$/', $bobot)
                    || !preg_match('/^-?\d+$/', $rupiah)) {
                    flash('galat', 'Bobot/rupiah perilaku berakhlak harus angka.');
                    redirect('disiplin_setting', ['bulan' => $bulan]);
                }
                disiplin_simpan_berakhlak($pdo, $nip, $bulan, $kriteria,
                    (float) $bobot, (int) $rupiah);
            }
            flash('sukses', 'Perilaku berakhlak disimpan.');
            redirect('disiplin_setting', ['bulan' => $bulan]);
        }

        if ($aksi === 'upacara_tambah') {
            $tgl = bersih($_POST['tgl_upacara'] ?? '');
            $ket = bersih($_POST['ket_upacara'] ?? '');
            if ($tgl === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
                flash('galat', 'Tanggal upacara tidak valid.');
            } else {
                upacara_set($pdo, $tgl, $ket !== '' ? $ket : 'Upacara', 'manual');
                flash('sukses', 'Tanggal upacara ditambahkan: ' . $tgl);
            }
            redirect('disiplin_setting', ['bulan' => $bulan]);
        }

        if ($aksi === 'upacara_hapus') {
            $tgl = bersih($_POST['tgl_upacara'] ?? '');
            upacara_hapus($pdo, $tgl);
            flash('sukses', 'Tanggal upacara dihapus: ' . $tgl);
            redirect('disiplin_setting', ['bulan' => $bulan]);
        }

        if ($aksi === 'upacara_auto') {
            $n = upacara_isi_otomatis($pdo, $bulan);
            flash('sukses', "Deteksi otomatis: $n tanggal upacara ditambahkan dari workcode.");
            redirect('disiplin_setting', ['bulan' => $bulan]);
        }
    }

    // Daftar pegawai + nilai berakhlak bulan ini untuk form.
    $pegawai = $pdo->prepare(
        'SELECT p.nip, p.nama,
                b.kriteria AS berakhlak_kriteria,
                b.bobot_persen AS berakhlak_bobot,
                b.rupiah AS berakhlak_rupiah
         FROM pegawai p
         LEFT JOIN disiplin_berakhlak b ON b.nip = p.nip AND b.bulan = ?
         ORDER BY CASE WHEN p.urutan = 0 THEN 1 ELSE 0 END, p.urutan, p.nama'
    );
    $pegawai->execute([$bulan]);

    view('disiplin_setting', [
        'judul' => 'Bobot & Rupiah',
        'aktif' => 'disiplin_setting',
        'bulan' => $bulan,
        'bulan_tersedia' => $bulanTersedia,
        'setting' => disiplin_setting_muat($pdo),
        'setting_def' => DISIPLIN_SETTING_AWAL,
        'upacara' => upacara_muat($pdo, $bulan),
        'upacara_auto' => upacara_deteksi_otomatis($pdo, $bulan),
        'upacara_ganda' => upacara_label_ganda($pdo, $bulan),
        'semua_tanggal' => tanggal_dalam_bulan($bulan),
        'pegawai' => $pegawai->fetchAll(),
    ]);
}

function route_disiplin_xlsx(PDO $pdo): void
{
    $bulan = bersih($_GET['bulan'] ?? '');
    if ($bulan === '') {
        flash('galat', 'Pilih bulan terlebih dahulu.');
        redirect('disiplin');
    }
    excel_kirim_disiplin($pdo, $bulan);
}

/**
 * API JSON — detail harian satu pegawai (read-only).
 * Hanya SELECT; tidak mengubah data atau perhitungan.
 */
function route_disiplin_detail(PDO $pdo): void
{
    $nip = bersih($_GET['nip'] ?? '');
    $bulan = bersih($_GET['bulan'] ?? '');
    if ($nip === '' || $bulan === '') {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['galat' => 'Parameter nip dan bulan wajib diisi.']);
        return;
    }
    $baris = disiplin_detail_harian($pdo, $nip, $bulan);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($baris, JSON_UNESCAPED_UNICODE);
}

function route_konfigurasi(PDO $pdo): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $galat = null;
        foreach ($_POST['kunci'] ?? [] as $kunci) {
            $kunci = bersih($kunci);
            $nilai = bersih($_POST["nilai_$kunci"] ?? '');
            if (!preg_match('/^-?\d+$/', $nilai)) {
                $galat = "Konfigurasi $kunci harus angka.";
                break;
            }
            db_set_konfigurasi($pdo, $kunci, $nilai);
        }
        if ($galat !== null) {
            flash('galat', $galat);
        } else {
            hitung_semua($pdo);
            flash('sukses', 'Konfigurasi disimpan dan rekap dihitung ulang.');
        }
        redirect('konfigurasi');
    }

    view('konfigurasi', [
        'judul' => 'Parameter Hitung',
        'aktif' => 'konfigurasi',
        'baris' => $pdo->query('SELECT kunci, nilai, keterangan FROM config ORDER BY kunci')
            ->fetchAll(),
    ]);
}
