<?php
/**
 * Hitung jumlah baris pada tabel utama sebuah database SQLite.
 * Dipakai deploy-db.bat untuk memeriksa apakah database berisi data.
 *
 * Pemakaian: php app/hitung-db.php <berkas.db>
 * Keluaran: "<pegawai> <absensi>" atau "0 0" bila gagal.
 */

declare(strict_types=1);

$path = $argv[1] ?? '';
if ($path === '' || !is_file($path)) {
    echo '0 0';
    exit(0);
}

try {
    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pegawai = (int) $pdo->query('SELECT COUNT(*) FROM pegawai')->fetchColumn();
    $absensi = (int) $pdo->query('SELECT COUNT(*) FROM absensi_mentah')->fetchColumn();
    echo $pegawai . ' ' . $absensi;
} catch (Throwable $e) {
    echo '0 0';
}

exit(0);
