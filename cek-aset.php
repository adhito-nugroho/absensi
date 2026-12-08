<?php
/**
 * Halaman diagnostik sementara — cek ketersediaan aset CSS/JS.
 * HAPUS setelah masalah terselesaikan.
 */
$root = __DIR__;
$css  = $root . '/assets/app.css';
$js   = $root . '/assets/app.js';

$dir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');

header('Content-Type: text/plain; charset=utf-8');
echo "=== Diagnostik Aset ===\n\n";
echo "SCRIPT_NAME   : " . ($_SERVER['SCRIPT_NAME'] ?? '-') . "\n";
echo "REQUEST_URI   : " . ($_SERVER['REQUEST_URI'] ?? '-') . "\n";
echo "HTTP_HOST     : " . ($_SERVER['HTTP_HOST'] ?? '-') . "\n";
echo "dir (aset)    : $dir\n\n";
echo "URL CSS       : $dir/assets/app.css\n";
echo "URL JS        : $dir/assets/app.js\n\n";
echo "File CSS ada  : " . (is_file($css) ? 'YA' : 'TIDAK') . "\n";
echo "File JS ada   : " . (is_file($js) ? 'YA' : 'TIDAK') . "\n";
echo "Ukuran CSS    : " . (is_file($css) ? number_format(filesize($css)) . ' bytes' : '-') . "\n";
echo "Ukuran JS     : " . (is_file($js) ? number_format(filesize($js)) . ' bytes' : '-') . "\n";
echo "mtime CSS     : " . (is_file($css) ? date('Y-m-d H:i:s', filemtime($css)) : '-') . "\n\n";
echo "PHP version   : " . PHP_VERSION . "\n";
echo "Server path   : $root\n";
