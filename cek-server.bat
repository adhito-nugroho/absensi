@echo off
setlocal enabledelayedexpansion

:: =======================================================
:: ABSENSI — Cek prasyarat di server (read-only, tidak mengubah apa pun)
:: Jalankan ini dulu sebelum deploy pertama.
:: =======================================================

set SERVER_USER=adit
set SERVER_IP=127.0.0.1
set SERVER_PORT=2222

set "REMOTE_DIR=C:\laragon\www\website-cdk\absensi"
set "REMOTE_PHP=C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe"
set "REMOTE_GIT=C:\laragon\bin\git\cmd\git.exe"

echo ======================================================
echo  ABSENSI — CEK PRASYARAT SERVER
echo  (hanya membaca, tidak mengubah apa pun)
echo ======================================================
echo *(Jika diminta password SSH, masukkan password akun server)*
echo.

echo [1/4] PHP di server...
ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "%REMOTE_PHP% -r ""echo 'versi      : ', PHP_VERSION, PHP_EOL; echo 'pdo_sqlite : ', in_array('sqlite', PDO::getAvailableDrivers()) ? 'AKTIF' : 'BELUM AKTIF', PHP_EOL; echo 'sqlite3    : ', class_exists('SQLite3') ? 'AKTIF' : 'BELUM AKTIF', PHP_EOL; echo 'zip        : ', class_exists('ZipArchive') ? 'AKTIF' : 'BELUM AKTIF', PHP_EOL; echo 'mbstring   : ', function_exists('mb_convert_encoding') ? 'AKTIF' : 'BELUM AKTIF', PHP_EOL;"""

echo.
echo [2/4] Git di server...
ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "%REMOTE_GIT% --version"

echo.
echo [3/4] Direktori aplikasi...
ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "if exist ""%REMOTE_DIR%"" (echo ADA) else (echo BELUM ADA - jalankan setup-server.bat)"

echo.
echo [4/4] Database di server...
ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "if exist ""%REMOTE_DIR%\data\absensi.db"" (for %%A in (""%REMOTE_DIR%\data\absensi.db"") do echo ADA, ukuran %%~zA byte) else (echo BELUM ADA - dibuat otomatis saat aplikasi dibuka)"

echo.
echo ======================================================
echo  Ringkasan yang perlu diperhatikan:
echo   - pdo_sqlite harus AKTIF. Jika BELUM, jalankan aktifkan-sqlite.bat
echo     lalu restart Apache di server.
echo   - Direktori aplikasi BELUM ADA berarti perlu setup-server.bat.
echo ======================================================
pause
