@echo off
REM =======================================================
REM  Skrip di sisi SERVER: siapkan skema database.
REM  Dipanggil oleh deploy-git.bat lewat ssh.
REM
REM  Argumen: %1 = direktori aplikasi, %2 = path php.exe
REM =======================================================
setlocal

set "REMOTE_DIR=%~1"
set "PHP=%~2"

if not exist "%REMOTE_DIR%\app\lib\db.php" (
    echo [server] GAGAL: app\lib\db.php tidak ditemukan di %REMOTE_DIR%
    exit /b 30
)

cd /d "%REMOTE_DIR%"

"%PHP%" -r "require 'app/lib/db.php'; require 'app/lib/disiplin.php'; $p = db_siapkan(db_connect()); $n = $p->query('SELECT COUNT(*) FROM pegawai')->fetchColumn(); echo '[server] Skema siap. Tabel pegawai: ', $n, ' baris', PHP_EOL;"

if errorlevel 1 (
    echo [server] GAGAL menyiapkan skema.
    echo [server] Kemungkinan ekstensi pdo_sqlite belum aktif di php.ini.
    exit /b 31
)

exit /b 0
