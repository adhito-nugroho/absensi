<?php
/**
 * Helper tampilan: render view, flash message, redirect.
 */

declare(strict_types=1);

/** Direktori akar proyek (satu tingkat di atas app/). */
function root_dir(): string
{
    return dirname(__DIR__, 2);
}

function view(string $nama, array $data = []): void
{
    $berkas = root_dir() . '/views/' . $nama . '.php';
    if (!is_file($berkas)) {
        http_response_code(500);
        echo 'View tidak ditemukan: ' . htmlspecialchars($nama);
        return;
    }

    // Render isi halaman ke buffer, lalu bungkus dengan layout.
    $isi = (static function (string $__berkas, array $__data): string {
        extract($__data, EXTR_SKIP);
        ob_start();
        require $__berkas;
        return (string) ob_get_clean();
    })($berkas, $data);

    $data['isi'] = $isi;
    $data['judul'] = $data['judul'] ?? 'Rekap Absensi';

    extract($data, EXTR_SKIP);
    require root_dir() . '/views/layout.php';
}

function redirect(string $rute, array $query = []): void
{
    $q = array_merge(['r' => $rute], $query);
    header('Location: index.php?' . http_build_query($q));
    exit;
}

function flash(string $jenis, string $pesan): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION['flash'][] = ['jenis' => $jenis, 'pesan' => $pesan];
}

function ambil_flash(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $pesan = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $pesan;
}

function e($nilai): string
{
    return htmlspecialchars((string) ($nilai ?? ''), ENT_QUOTES, 'UTF-8');
}

/** URL internal dengan mempertahankan ?r= */
function url(string $rute, array $query = []): string
{
    return 'index.php?' . http_build_query(array_merge(['r' => $rute], $query));
}

/**
 * URL aset (CSS, JS) yang selalu benar tanpa peduli letak subfolder.
 * Memakai path absolut dari root server berdasarkan SCRIPT_NAME.
 */
function aset(string $path): string
{
    // SCRIPT_NAME = /absensi/index.php atau /website-cdk/absensi/index.php, dll.
    $dir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
    return $dir . '/' . ltrim($path, '/');
}

/**
 * Informasi database aktif.
 * Mengembalikan array:
 *   path       - path DB yang sedang dipakai
 *   dari_env   - true bila dari env ABSENSI_DB
 *   db_lain    - array path DB lain yang ditemukan terbaca (kandidat konflik)
 */
function db_info(): array
{
    // Satu-satunya sumber path aktif adalah db_path() (db.php), yang membaca
    // ABSENSI_DB atau <root>/data/absensi.db. Jangan menyusun path di view.
    $path = db_path();
    $dariEnv = (getenv('ABSENSI_DB') !== false && getenv('ABSENSI_DB') !== '');
    $aktif = realpath($path) ?: $path;

    // Deteksi file database lain yang bisa dibaca. Ini penting karena deploy
    // manual / salinan dari server bisa meninggalkan file .db kedua di data/.
    $kandidat = [];
    $daftar = [$path];
    $dataDir = root_dir() . DIRECTORY_SEPARATOR . 'data';
    foreach (['*.db', '*.sqlite', '*.sqlite3'] as $pola) {
        foreach (glob($dataDir . DIRECTORY_SEPARATOR . $pola) ?: [] as $berkas) {
            $daftar[] = $berkas;
        }
    }

    foreach ($daftar as $berkas) {
        if (!is_file($berkas) || !is_readable($berkas)) {
            continue;
        }
        $nyata = realpath($berkas) ?: $berkas;
        if ($nyata === $aktif) {
            continue;
        }
        $kandidat[$nyata] = $berkas;
    }
    ksort($kandidat);

    return [
        'path' => $path,
        'dari_env' => $dariEnv,
        'db_lain' => array_values($kandidat),
    ];
}

function db_lokasi(): string
{
    return db_path();
}

/**
 * Ikon garis (stroke) untuk antarmuka.
 * Semua path memakai viewBox 24x24 agar konsisten.
 */
function ikon(string $nama, string $kelas = 'h-5 w-5'): string
{
    $path = [
        'beranda' => '<path d="m3 10.5 9-7.5 9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9 21v-6h6v6"/>',
        'rekap' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M3 14h18M9 4v16"/>',
        'disiplin' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 11 2 2 4-4"/>',
        'validasi' => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/>',
        'jadwal' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'pegawai' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'ijin' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8M8 9h2"/>',
        'konfigurasi' => '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3"/><path d="M1 14h6M9 8h6M17 16h6"/>',
        'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'tutup' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'grip' => '<circle cx="9" cy="6" r="1"/><circle cx="15" cy="6" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="9" cy="18" r="1"/><circle cx="15" cy="18" r="1"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'hapus' => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/>',
        'ulang' => '<path d="M21 12a9 9 0 0 1-15.5 6.3L3 16"/><path d="M3 12a9 9 0 0 1 15.5-6.3L21 8"/><path d="M21 3v5h-5M3 21v-5h5"/>',
        'sparkles' => '<path d="m12 3 1.8 4.7L18 9.5l-4.2 1.8L12 16l-1.8-4.7L6 9.5l4.2-1.8L12 3Z"/><path d="m19 15 .8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8L19 15Z"/>',
        'panah' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'alert' => '<path d="M10.3 3.6 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.6a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'database' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
        'check' => '<path d="m5 12 4.5 4.5L19 7"/>',
        'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="m7 14 3-3 3 2 4-5"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'lock' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/>',
        'filter' => '<path d="M4 5h16M7 12h10M10 19h4"/>',
        'kalender' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'waktu' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'koin' => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 10v4M18 10v4"/>',
        'target' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
        'simpan' => '<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/><path d="M17 21v-8H7v8M7 3v5h8"/>',
        'daftar' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'bersih' => '<path d="m3 21 5-5"/><path d="m6 16 5-5"/><path d="m9 13 5-5"/><path d="m12 10 5-5"/><path d="m15 7 5-5"/><path d="M14 4h6v6"/>',
    ];

    $isi = $path[$nama] ?? '<circle cx="12" cy="12" r="9"/>';

    return '<svg class="' . e($kelas) . '" viewBox="0 0 24 24" fill="none" '
        . 'stroke="currentColor" stroke-width="1.8" stroke-linecap="round" '
        . 'stroke-linejoin="round" aria-hidden="true">' . $isi . '</svg>';
}

/** Label bulan Indonesia dari format YYYY-MM. */
function label_bulan(string $bulan): string
{
    $nama = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    if (!preg_match('/^(\d{4})-(\d{2})$/', $bulan, $m)) {
        return $bulan;
    }
    return ($nama[(int) $m[2]] ?? $m[2]) . ' ' . $m[1];
}

/** Label tanggal lengkap: "Senin, 8 Desember 2026". */
function label_tanggal(string $tgl): string
{
    $ts = strtotime($tgl);
    if ($ts === false) {
        return $tgl;
    }
    $hari = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
        5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    $bulan = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
    return $hari[(int) date('N', $ts)] . ', ' . (int) date('j', $ts) . ' '
        . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

/** Label tanggal ringkas: "8 Des". */
function label_tanggal_singkat(string $tgl): string
{
    $ts = strtotime($tgl);
    if ($ts === false) {
        return $tgl;
    }
    $bulan = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
    return (int) date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)];
}

/** Format waktu simpan database agar mudah dibaca. */
function label_waktu(string $waktu): string
{
    $ts = strtotime($waktu);
    if ($ts === false) {
        return $waktu;
    }
    return label_tanggal_singkat(date('Y-m-d', $ts))
        . ' ' . date('H:i', $ts);
}

/** Inisial dua kata pertama untuk avatar. */
function inisial(string $nama): string
{
    $kata = preg_split('/\s+/', trim($nama)) ?: [];
    $hasil = '';
    foreach (array_slice($kata, 0, 2) as $k) {
        if ($k !== '') {
            $hasil .= mb_strtoupper(mb_substr($k, 0, 1));
        }
    }
    return $hasil !== '' ? $hasil : '?';
}

/** Label avatar: 4 digit terakhir NIP agar nama berinisial sama dapat dibedakan. */
function avatar_nip(string $nip, string $nama = ''): string
{
    $bersih = preg_replace('/\s+/', '', trim($nip)) ?? '';
    if ($bersih !== '') {
        return mb_strlen($bersih) > 4 ? mb_substr($bersih, -4) : $bersih;
    }
    return inisial($nama);
}
