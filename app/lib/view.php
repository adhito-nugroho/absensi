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

function db_lokasi(): string
{
    return db_path();
}
