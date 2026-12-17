<?php
/**
 * Skema SQLite dan akses data.
 *
 * Skema ini SENGAJA identik dengan versi Python supaya database yang sudah
 * ada tetap terbaca. Lokasi default: <root>/data/absensi.db
 */

declare(strict_types=1);

require_once __DIR__ . '/rules.php';

const KONFIG_DEFAULT = [
    'istirahat_menit' => '60',
    'batas_toleransi_menit' => '30',
    'durasi_ijin_menit' => '510',
    // Lupa absen TANPA surat: hari kerja, tanpa kode ijin, absen tidak lengkap.
    'lupa_absen_tanpa_surat_menit' => '0',
];

const SKEMA = <<<'SQL'
CREATE TABLE IF NOT EXISTS config (
    kunci       TEXT PRIMARY KEY,
    nilai       TEXT NOT NULL,
    keterangan  TEXT NOT NULL DEFAULT ''
);

CREATE TABLE IF NOT EXISTS pegawai (
    nip          TEXT PRIMARY KEY,
    nama         TEXT NOT NULL,
    unit_kerja   TEXT NOT NULL DEFAULT '',
    jenis        TEXT NOT NULL DEFAULT '',
    -- Urutan tampil di rekap. 0 = belum diatur (ditaruh paling akhir).
    urutan       INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS sesi_jadwal (
    sesi        TEXT NOT NULL,
    grup_hari   TEXT NOT NULL,
    jam_mulai   TEXT NOT NULL,
    jam_selesai TEXT NOT NULL,
    dikonfirmasi INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (sesi, grup_hari)
);

CREATE TABLE IF NOT EXISTS sesi_jadwal_pembanding (
    sesi        TEXT NOT NULL,
    grup_hari   TEXT NOT NULL,
    jam_mulai   TEXT NOT NULL,
    jam_selesai TEXT NOT NULL,
    jumlah_baris INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (sesi, grup_hari)
);

CREATE TABLE IF NOT EXISTS pegawai_sesi (
    nip  TEXT PRIMARY KEY REFERENCES pegawai(nip) ON DELETE CASCADE,
    sesi TEXT NOT NULL,
    sumber TEXT NOT NULL DEFAULT 'default',
    dikonfirmasi INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS ijin_aturan_durasi (
    kode       TEXT PRIMARY KEY,
    arti       TEXT NOT NULL DEFAULT '',
    menit      INTEGER NOT NULL,
    syarat     TEXT NOT NULL DEFAULT 'selalu',
    dikonfirmasi INTEGER NOT NULL DEFAULT 0,
    catatan    TEXT NOT NULL DEFAULT '',
    keterangan TEXT NOT NULL DEFAULT ''
);

CREATE TABLE IF NOT EXISTS absensi_mentah (
    nip            TEXT NOT NULL,
    tgl            TEXT NOT NULL,
    nama_pegawai   TEXT NOT NULL DEFAULT '',
    unit_kerja     TEXT NOT NULL DEFAULT '',
    jenis          TEXT NOT NULL DEFAULT '',
    shift          TEXT NOT NULL DEFAULT '',
    hari           TEXT NOT NULL DEFAULT '',
    waktu_masuk    TEXT NOT NULL DEFAULT '',
    lokasi_masuk   TEXT NOT NULL DEFAULT '',
    wfo_wfh_masuk  TEXT NOT NULL DEFAULT '',
    waktu_siang    TEXT NOT NULL DEFAULT '',
    lokasi_siang   TEXT NOT NULL DEFAULT '',
    waktu_keluar   TEXT NOT NULL DEFAULT '',
    lokasi_keluar  TEXT NOT NULL DEFAULT '',
    wfo_wfh_keluar TEXT NOT NULL DEFAULT '',
    workcode       TEXT NOT NULL DEFAULT '',
    ijin           TEXT NOT NULL DEFAULT '',
    ijin_approve   TEXT NOT NULL DEFAULT '',
    menit_terlambat TEXT NOT NULL DEFAULT '',
    toleransi_ganti TEXT NOT NULL DEFAULT '',
    dihitung_terlambat_menit_flexi_working TEXT NOT NULL DEFAULT '',
    durasi_pulang_cepat TEXT NOT NULL DEFAULT '',
    durasi_dihitung_jam TEXT NOT NULL DEFAULT '',
    tidak_apel     TEXT NOT NULL DEFAULT '',
    tidak_senam    TEXT NOT NULL DEFAULT '',
    berkas         TEXT NOT NULL DEFAULT '',
    diimpor_pada   TEXT NOT NULL DEFAULT (datetime('now')),
    PRIMARY KEY (nip, tgl)
);

CREATE TABLE IF NOT EXISTS absensi_hitung (
    nip             TEXT NOT NULL,
    tgl             TEXT NOT NULL,
    sesi            TEXT NOT NULL DEFAULT '',
    grup_hari       TEXT NOT NULL DEFAULT '',
    mulai_detik     INTEGER,
    selesai_standar_detik INTEGER,
    selesai_override_detik INTEGER,
    menit_terlambat INTEGER NOT NULL DEFAULT 0,
    toleransi_ganti INTEGER,
    dihitung_terlambat INTEGER,
    durasi_dihitung_menit INTEGER NOT NULL DEFAULT 0,
    durasi_pulang_cepat INTEGER,
    sumber_durasi   TEXT NOT NULL DEFAULT '',
    catatan         TEXT NOT NULL DEFAULT '',
    dihitung_pada   TEXT NOT NULL DEFAULT (datetime('now')),
    PRIMARY KEY (nip, tgl)
);

-- Tanggal upacara per bulan (tidak tentu). sumber: 'auto' (dari workcode)
-- atau 'manual' (diisi pengguna).
CREATE TABLE IF NOT EXISTS upacara_tanggal (
    tgl        TEXT PRIMARY KEY,
    keterangan TEXT NOT NULL DEFAULT '',
    sumber     TEXT NOT NULL DEFAULT 'manual'
);

-- Bobot & rupiah untuk rekap disiplin.
CREATE TABLE IF NOT EXISTS disiplin_setting (
    kunci      TEXT PRIMARY KEY,
    nilai      TEXT NOT NULL DEFAULT '0',
    keterangan TEXT NOT NULL DEFAULT ''
);

-- Nilai "Perilaku Berakhlak" per pegawai per bulan (diisi manual).
CREATE TABLE IF NOT EXISTS disiplin_berakhlak (
    nip         TEXT NOT NULL,
    bulan       TEXT NOT NULL,
    kriteria    TEXT NOT NULL DEFAULT '',
    bobot_persen REAL NOT NULL DEFAULT 0,
    rupiah      INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (nip, bulan)
);
SQL;

const HITUNG_KOLOM = [
    'nip', 'tgl', 'sesi', 'grup_hari', 'mulai_detik',
    'selesai_standar_detik', 'selesai_override_detik',
    'menit_terlambat', 'toleransi_ganti', 'dihitung_terlambat',
    'durasi_dihitung_menit', 'durasi_pulang_cepat', 'sumber_durasi', 'catatan',
];

/**
 * Aturan ijin resmi.
 * Kolom terakhir = keterangan singkat untuk kolom MASUK/KELUAR saat jam kosong.
 */
const IJIN_ATURAN_AWAL = [
    ['DLLK', 'Dinas Luar Luar Kota (penuh hari)', 510, 'selalu', 1, 'Konfirmasi pengguna: DLLK selalu penuh hari.', 'DL'],
    ['DLLK-S', 'Dinas Luar Luar Kota setengah hari (tidak absen pulang)', 0, 'selalu', 1, 'Konfirmasi pengguna: DLLK-S setengah hari, durasi 00:00.', 'DL'],
    ['DLDK-S', 'Dinas Luar Dalam Kota setengah hari', 510, 'selalu', 1, 'Konfirmasi pengguna: DLDK-S penuh 08:30 walau namanya setengah hari.', 'DL'],
    ['DLDK-P', 'Dinas Luar Dalam Kota penuh hari', 510, 'selalu', 1, 'Konfirmasi pengguna: DLDK-P penuh hari. Data: 15/15 baris 08:30.', 'DL'],
    ['KTL', 'Kehadiran Tugas Lapangan (tidak absen datang/pulang)', 0, 'selalu', 1, 'Konfirmasi pengguna: KTL durasi 00:00.', 'DL'],
    ['KTL-S', 'Kehadiran Tugas Lapangan setengah hari', 510, 'ada_timestamp', 1, 'Konfirmasi pengguna: KTL-S 08:30 bila ada absen.', 'DL'],
    ['LA', 'Lupa Absen dengan surat keterangan', 510, 'selalu', 1, 'Konfirmasi pengguna: LA (dengan surat) 08:30.', 'LA(Suket)'],
    ['CS', 'Cuti Sakit', 450, 'selalu', 1, 'Konfirmasi pengguna: CS cuti sakit, 07:30 dari sumber.', 'CS'],
    ['CM', 'Cuti Bersalin', 0, 'selalu', 0, 'Status di data: Not-Approve. Keterangan tampilan saja.', 'CM'],
];

/** Jam sesi resmi dari pengguna. */
const SESI_JADWAL_AWAL = [
    ['SESI I', 'Senin-Kamis', '07:30:00', '15:30:00'],
    ['SESI I', 'Jumat', '07:30:00', '16:30:00'],
    ['SESI II', 'Senin-Kamis', '08:00:00', '16:00:00'],
    ['SESI II', 'Jumat', '07:30:00', '16:30:00'],
];

const PEGAWAI_SESI_I_RESMI = [
    'ANDIKA ADI SANJAYA PUTRA',
    'AZIS NORMALA PUTRI',
    'MARIANTO',
];

/**
 * Urutan tampil pegawai yang diminta kantor: 30 PNS lebih dulu, lalu PPPK/P3K.
 * Dipakai hanya bila belum ada urutan yang diatur (semua urutan = 0), supaya
 * susunan manual lewat halaman Pegawai & Sesi tidak tertimpa.
 */
const URUTAN_PEGAWAI_AWAL = [
    '197603282000032003', // ENDANG HANDAYANI S.P., M.Si.
    '197903082010011005', // ANDIKA ADI SANJAYA PUTRA S.E., M.Sos.
    '197609181996031003', // BUDY HARTONO S.Hut.
    '198401132009031002', // RIZKY FIRMANSYAH S.Hut.
    '197309111998031004', // SAMSU NASTAIN S.P.
    '197007151998031007', // PURWO YULIANTO S.P.
    '197101121998031010', // SOFYAN SUHARDIONO S.P.
    '196911031998031008', // SUWIYONO S.P.
    '197001071998031009', // SOIMAN SST
    '197004031998032006', // HARTANTI S.P.
    '197005101998031015', // GATOT BUDI SANTOSO
    '196901251998031004', // SARPAN S.P.
    '196902021998031006', // AKHMAD BISRI S.P.
    '197203121998031004', // MUJIYONO S.P.
    '196905162000031004', // DUL ROKIM S.P.
    '198402142010011011', // ADHITO NUGROHO S.Kom.
    '197109161998032004', // UMI CHOMSATUR ROCHMAH S.P.
    '197203091994031004', // DWI DANANG HENDRIYANTO
    '198108172010012018', // SRI AGUS INDARYANI S.Hut.
    '198107112009012003', // DIAN ANGGRAENI SETYANINGRUM S.P.
    '197406282007011007', // JUMAIDI
    '199206032020122010', // AZIS NORMALA PUTRI A.Md.
    '199703022025042008', // GISKA PUTRI ALISTA A.Md.
    '199507192019031007', // IMAD AQIL RABBANI
    '199710262022041001', // SYAMSUL MA'ARIF
    '199803282022041001', // MUHAMMAD SAUQI AL BANA
    '199906022022041001', // ADI MUHAMMAD NURSYAHID
    '200005112022041002', // RIZKI PRATAMA W.P
    '200207292022042001', // SRI NURUL KHOTIMAH
    '200210172022042001', // MUSTIKA WAHAMALATUL GINA
    // P3K / PPPK
    '199503132022211001', // CEPI RETENDI SETIAWAN S.M.
    '200207122023211001', // DEDI JUNAEDI
    '197809302025211047', // MARIANTO (PPPK PW)
    '199505092022212001', // MUHIMATUN NI'MAH
];

/**
 * Bobot & rupiah untuk rekap disiplin. Semua default 0 supaya aplikasi tidak
 * mengarang nilai; pengguna mengisinya di halaman Rekap Disiplin.
 */
const DISIPLIN_SETTING_AWAL = [
    'tidak_masuk_bobot' => ['0', 'Bobot (%) tidak masuk tanpa keterangan'],
    'tidak_masuk_rupiah' => ['0', 'Rupiah per kali tidak masuk'],
    'lupa_absen_bobot' => ['0', 'Bobot (%) lupa absen tanpa pernyataan TTD'],
    'lupa_absen_rupiah' => ['0', 'Rupiah per kali lupa absen'],
    'apel_bobot' => ['0', 'Bobot (%) tidak apel/upacara/senam'],
    'apel_rupiah' => ['0', 'Rupiah per kali tidak apel/upacara/senam'],
    'telat90_bobot' => ['0', 'Bobot (%) keterlambatan >= 90 menit per hari'],
    'telat90_rupiah' => ['0', 'Rupiah per hari keterlambatan >= 90 menit'],
    'telat_kurang90_bobot' => ['0', 'Bobot (%) akumulasi keterlambatan < 90 menit'],
    'telat_kurang90_rupiah' => ['0', 'Rupiah per menit akumulasi'],
    'cuti_bobot' => ['0', 'Bobot (%) cuti di luar cuti tahunan'],
    'cuti_rupiah' => ['0', 'Rupiah per hari cuti'],
    'berakhlak_bobot' => ['0', 'Bobot (%) perilaku berakhlak'],
    'berakhlak_rupiah' => ['0', 'Rupiah perilaku berakhlak'],
];

function db_path(): string
{
    $env = getenv('ABSENSI_DB');
    if ($env !== false && $env !== '') {
        return $env;
    }
    return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'absensi.db';
}

function db_connect(?string $path = null): PDO
{
    $path = $path ?? db_path();
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    return $pdo;
}

function db_buat_skema(PDO $pdo): void
{
    $pdo->exec(SKEMA);
    db_migrasi_kolom($pdo);
}

function db_migrasi_kolom(PDO $pdo): void
{
    $tambahan = [
        'absensi_hitung' => ['sumber_durasi' => "TEXT NOT NULL DEFAULT ''"],
        'ijin_aturan_durasi' => ['keterangan' => "TEXT NOT NULL DEFAULT ''"],
        'pegawai' => ['urutan' => 'INTEGER NOT NULL DEFAULT 0'],
    ];
    foreach ($tambahan as $tabel => $kolom) {
        $ada = [];
        foreach ($pdo->query("PRAGMA table_info($tabel)") as $r) {
            $ada[$r['name']] = true;
        }
        if (!$ada) {
            continue;
        }
        foreach ($kolom as $nama => $definisi) {
            if (!isset($ada[$nama])) {
                $pdo->exec("ALTER TABLE $tabel ADD COLUMN $nama $definisi");
            }
        }
    }
}

function db_isi_konfigurasi_awal(PDO $pdo): void
{
    $stmt = $pdo->prepare('INSERT OR IGNORE INTO config (kunci, nilai) VALUES (?, ?)');
    foreach (KONFIG_DEFAULT as $kunci => $nilai) {
        $stmt->execute([$kunci, $nilai]);
    }
}

function db_isi_ijin_aturan_awal(PDO $pdo): void
{
    $stmt = $pdo->prepare(
        'INSERT OR IGNORE INTO ijin_aturan_durasi '
        . '(kode, arti, menit, syarat, dikonfirmasi, catatan, keterangan) '
        . 'VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    foreach (IJIN_ATURAN_AWAL as $b) {
        $stmt->execute($b);
    }
    // Isi keterangan yang masih kosong pada database lama.
    $upd = $pdo->prepare(
        "UPDATE ijin_aturan_durasi SET keterangan = ? "
        . "WHERE kode = ? AND (keterangan IS NULL OR keterangan = '')"
    );
    foreach (IJIN_ATURAN_AWAL as $b) {
        if ($b[6] !== '') {
            $upd->execute([$b[6], $b[0]]);
        }
    }
    // Ganti keterangan bawaan lama pada database yang sudah ada.
    $pdo->exec(
        "UPDATE ijin_aturan_durasi SET keterangan = 'DL' "
        . "WHERE kode IN ('KTL', 'KTL-S') AND keterangan = 'KTL'"
    );
    $pdo->exec(
        "UPDATE ijin_aturan_durasi SET keterangan = 'LA(Suket)' "
        . "WHERE kode = 'LA' AND keterangan = 'LA'"
    );
}

function db_isi_jadwal_resmi(PDO $pdo, bool $timpa = false): int
{
    $sql = $timpa
        ? 'INSERT INTO sesi_jadwal (sesi, grup_hari, jam_mulai, jam_selesai, dikonfirmasi) '
            . 'VALUES (?, ?, ?, ?, 1) '
            . 'ON CONFLICT(sesi, grup_hari) DO UPDATE SET jam_mulai = excluded.jam_mulai, '
            . 'jam_selesai = excluded.jam_selesai, dikonfirmasi = 1'
        : 'INSERT OR IGNORE INTO sesi_jadwal '
            . '(sesi, grup_hari, jam_mulai, jam_selesai, dikonfirmasi) VALUES (?, ?, ?, ?, 1)';
    $stmt = $pdo->prepare($sql);
    foreach (SESI_JADWAL_AWAL as $b) {
        $stmt->execute($b);
    }
    return count(SESI_JADWAL_AWAL);
}

function db_baca_konfigurasi(PDO $pdo): array
{
    $hasil = [];
    foreach ($pdo->query('SELECT kunci, nilai FROM config') as $r) {
        $hasil[$r['kunci']] = $r['nilai'];
    }
    return $hasil;
}

function db_baca_konfigurasi_int(PDO $pdo): array
{
    $hasil = [];
    foreach (db_baca_konfigurasi($pdo) as $kunci => $nilai) {
        if (!preg_match('/^-?\d+$/', trim($nilai))) {
            throw new RuntimeException("Konfigurasi '$kunci' harus integer, ditemukan: '$nilai'");
        }
        $hasil[$kunci] = (int) $nilai;
    }
    return $hasil;
}

function db_set_konfigurasi(PDO $pdo, string $kunci, $nilai): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO config (kunci, nilai) VALUES (?, ?) '
        . 'ON CONFLICT(kunci) DO UPDATE SET nilai = excluded.nilai'
    );
    $stmt->execute([$kunci, (string) $nilai]);
}

/** @return array<string, array{mulai:int,selesai:int,dikonfirmasi:bool}> */
function db_muat_jadwal(PDO $pdo): array
{
    $hasil = [];
    foreach ($pdo->query('SELECT sesi, grup_hari, jam_mulai, jam_selesai, dikonfirmasi FROM sesi_jadwal') as $r) {
        $mulai = parse_waktu($r['jam_mulai']);
        $selesai = parse_waktu($r['jam_selesai']);
        if ($mulai === null || $selesai === null) {
            throw new RuntimeException(
                "Jadwal {$r['sesi']}/{$r['grup_hari']} tidak valid: "
                . "'{$r['jam_mulai']}'-'{$r['jam_selesai']}'"
            );
        }
        $hasil[$r['sesi'] . '|' . $r['grup_hari']] = [
            'sesi' => $r['sesi'],
            'grup_hari' => $r['grup_hari'],
            'mulai' => $mulai,
            'selesai' => $selesai,
            'dikonfirmasi' => (bool) $r['dikonfirmasi'],
        ];
    }
    return $hasil;
}

/** @return array<string,string> nip -> sesi */
function db_muat_pegawai_sesi(PDO $pdo): array
{
    $hasil = [];
    foreach ($pdo->query('SELECT nip, sesi FROM pegawai_sesi') as $r) {
        $hasil[$r['nip']] = $r['sesi'];
    }
    return $hasil;
}

/** @return array<string, array> kode -> {arti, menit, syarat, dikonfirmasi, keterangan} */
function db_muat_aturan_ijin(PDO $pdo): array
{
    $hasil = [];
    $sql = 'SELECT kode, arti, menit, syarat, dikonfirmasi, keterangan FROM ijin_aturan_durasi';
    foreach ($pdo->query($sql) as $r) {
        $hasil[$r['kode']] = [
            'arti' => $r['arti'],
            'menit' => (int) $r['menit'],
            'syarat' => $r['syarat'],
            'dikonfirmasi' => (bool) $r['dikonfirmasi'],
            'keterangan' => $r['keterangan'],
        ];
    }
    return $hasil;
}

/** Set sesi pegawai sesuai keputusan pengguna (semua SESI II kecuali tiga nama). */
function db_terapkan_pegawai_sesi_resmi(PDO $pdo, bool $timpa = false): array
{
    $pegawai = $pdo->query('SELECT nip, nama FROM pegawai')->fetchAll();
    $sesi1 = [];
    $jumlah2 = 0;

    $sql = 'INSERT INTO pegawai_sesi (nip, sesi, sumber, dikonfirmasi) '
        . "VALUES (?, ?, 'konfirmasi_pengguna', 1) "
        . 'ON CONFLICT(nip) DO UPDATE SET sesi = excluded.sesi, '
        . 'sumber = excluded.sumber, dikonfirmasi = 1';
    if (!$timpa) {
        $sql .= ' WHERE pegawai_sesi.dikonfirmasi = 0';
    }
    $stmt = $pdo->prepare($sql);

    $adaSesi1 = [];
    foreach ($pegawai as $p) {
        $nama = strtoupper(bersih($p['nama']));
        $cocok = false;
        foreach (PEGAWAI_SESI_I_RESMI as $acuan) {
            if (strncmp($nama, $acuan, strlen($acuan)) === 0) {
                $cocok = true;
                $adaSesi1[$acuan] = true;
                break;
            }
        }
        $sesi = $cocok ? SESI_1 : SESI_2;
        if ($cocok) {
            $sesi1[] = $p['nama'];
        } else {
            $jumlah2++;
        }
        $stmt->execute([$p['nip'], $sesi]);
    }

    $tidakDitemukan = [];
    foreach (PEGAWAI_SESI_I_RESMI as $acuan) {
        if (!isset($adaSesi1[$acuan])) {
            $tidakDitemukan[] = $acuan;
        }
    }

    return [
        'sesi_1' => $sesi1,
        'jumlah_sesi_2' => $jumlah2,
        'tidak_ditemukan' => $tidakDitemukan,
    ];
}

/** Inisialisasi lengkap (dipakai web dan CLI). */
function db_siapkan(?PDO $pdo = null): PDO
{
    $pdo = $pdo ?? db_connect();
    db_buat_skema($pdo);
    db_isi_konfigurasi_awal($pdo);
    db_isi_ijin_aturan_awal($pdo);
    db_isi_jadwal_resmi($pdo);
    db_isi_disiplin_awal($pdo);
    db_terapkan_urutan_awal($pdo);
    return $pdo;
}

/**
 * Isi urutan tampil awal dari URUTAN_PEGAWAI_AWAL.
 *
 * Hanya berjalan bila SELURUH pegawai masih urutan = 0 (belum pernah diatur),
 * agar susunan yang sudah disimpan pengguna tidak tertimpa. Pegawai yang tidak
 * ada di daftar ditaruh di belakang, urut nama.
 */
function db_terapkan_urutan_awal(PDO $pdo): int
{
    $terisi = (int) $pdo->query('SELECT COUNT(*) FROM pegawai WHERE urutan <> 0')->fetchColumn();
    if ($terisi > 0) {
        return 0;
    }

    $nama = [];
    foreach ($pdo->query('SELECT nip, nama FROM pegawai') as $r) {
        $nama[$r['nip']] = $r['nama'];
    }

    $urut = [];
    foreach (URUTAN_PEGAWAI_AWAL as $nip) {
        if (isset($nama[$nip])) {
            $urut[] = $nip;
            unset($nama[$nip]);
        }
    }
    asort($nama);
    foreach (array_keys($nama) as $nip) {
        $urut[] = $nip;
    }

    $stmt = $pdo->prepare('UPDATE pegawai SET urutan = ? WHERE nip = ?');
    $i = 0;
    foreach ($urut as $nip) {
        $stmt->execute([++$i, $nip]);
    }
    return $i;
}

/** Isi bobot/rupiah disiplin awal (semua 0, diisi pengguna). */
function db_isi_disiplin_awal(PDO $pdo): void
{
    $stmt = $pdo->prepare(
        'INSERT OR IGNORE INTO disiplin_setting (kunci, nilai) VALUES (?, ?)'
    );
    foreach (DISIPLIN_SETTING_AWAL as $kunci => [$nilai, $_ket]) {
        $stmt->execute([$kunci, $nilai]);
    }
}

/** Simpan urutan tampil pegawai. $daftarNip urut dari atas. */
function db_simpan_urutan_pegawai(PDO $pdo, array $daftarNip): int
{
    $stmt = $pdo->prepare('UPDATE pegawai SET urutan = ? WHERE nip = ?');
    $n = 0;
    foreach ($daftarNip as $i => $nip) {
        $stmt->execute([$i + 1, bersih($nip)]);
        $n++;
    }
    return $n;
}

/**
 * Pindahkan satu pegawai ke posisi tertentu, lalu rapikan nomor urut.
 * $posisi 1-based.
 */
function db_pindah_pegawai(PDO $pdo, string $nip, int $posisi): void
{
    $daftar = [];
    foreach ($pdo->query('SELECT nip FROM pegawai ORDER BY urutan, nama') as $r) {
        $daftar[] = $r['nip'];
    }
    $daftar = array_values(array_filter($daftar, static fn($n) => $n !== $nip));
    $posisi = max(1, min($posisi, count($daftar) + 1));
    array_splice($daftar, $posisi - 1, 0, [$nip]);
    db_simpan_urutan_pegawai($pdo, $daftar);
}

/** Daftar pegawai dengan urutan tampil (yang belum diatur ditaruh akhir). */
function db_pegawai_berurut(PDO $pdo): array
{
    return $pdo->query(
        'SELECT nip, nama, unit_kerja, jenis, urutan FROM pegawai '
        . 'ORDER BY CASE WHEN urutan = 0 THEN 1 ELSE 0 END, urutan, nama'
    )->fetchAll();
}
