@echo off
setlocal enabledelayedexpansion

:: =======================================================
:: ABSENSI — Aktifkan ekstensi SQLite di php.ini SERVER
::
:: Kenapa perlu: Laragon PHP 8.1 mengirim php.ini dengan
::   ;extension=pdo_sqlite
::   ;extension=sqlite3
:: masih dikomentari. Tanpa dua ekstensi ini aplikasi akan
:: gagal dengan pesan "could not find driver".
::
:: Script ini mengaktifkannya dan membuat cadangan php.ini.
:: =======================================================

set SERVER_USER=adit
set SERVER_IP=127.0.0.1
set SERVER_PORT=2222

:: Direktori aplikasi di server (tempat skrip bantu berada)
set "REMOTE_DIR=C:\laragon\www\website-cdk\absensi"

set "REMOTE_PHP_DIR=C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64"
set "REMOTE_PHP=%REMOTE_PHP_DIR%\php.exe"
set "REMOTE_INI=%REMOTE_PHP_DIR%\php.ini"

echo ======================================================
echo  ABSENSI — AKTIFKAN SQLITE DI SERVER
echo  php.ini : %REMOTE_INI%
echo ======================================================
echo.

echo [1/4] Status ekstensi saat ini...
ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "%REMOTE_PHP% -r ""echo 'pdo_sqlite : ', in_array('sqlite', PDO::getAvailableDrivers()) ? 'AKTIF' : 'BELUM AKTIF', PHP_EOL; echo 'sqlite3    : ', class_exists('SQLite3') ? 'AKTIF' : 'BELUM AKTIF', PHP_EOL; echo 'zip        : ', class_exists('ZipArchive') ? 'AKTIF' : 'BELUM AKTIF', PHP_EOL;"""

echo.
echo [2/4] Mencadangkan php.ini dan mengaktifkan ekstensi...
echo *(Jika diminta password SSH, masukkan password akun server)*
echo.

:: Skrip bantu dikirim lewat scp ke folder .deploy (di luar DEPLOY_PATHS),
:: supaya tidak tertimpa saat deploy kode berjalan.
set "RUN_DIR=%REMOTE_DIR%\.deploy"
ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "if not exist ""%RUN_DIR%"" mkdir ""%RUN_DIR%""" 2>nul
scp -P %SERVER_PORT% "app\aktifkan-sqlite-server.bat" "%SERVER_USER%@%SERVER_IP%:%RUN_DIR:\=/%/aktifkan-sqlite-server.bat"
if errorlevel 1 (
    echo [ERROR] Gagal mengirim skrip bantu ke server.
    echo Pastikan folder %REMOTE_DIR% sudah ada ^(jalankan setup-server.bat^).
    pause
    exit /b 1
)

ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "call ""%RUN_DIR%\aktifkan-sqlite-server.bat"" ""%REMOTE_INI%"""

if errorlevel 1 (
    echo.
    echo [ERROR] Gagal mengubah php.ini di server.
    echo Lakukan manual: buka %REMOTE_INI% di server, hapus titik-koma pada
    echo    ;extension=pdo_sqlite   -^>   extension=pdo_sqlite
    echo    ;extension=sqlite3     -^>   extension=sqlite3
    pause
    exit /b 1
)

echo.
echo [3/4] Memeriksa hasil...
ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "%REMOTE_PHP% -r ""echo 'pdo_sqlite : ', in_array('sqlite', PDO::getAvailableDrivers()) ? 'AKTIF' : 'BELUM AKTIF', PHP_EOL; echo 'sqlite3    : ', class_exists('SQLite3') ? 'AKTIF' : 'BELUM AKTIF', PHP_EOL;"""

echo.
echo [4/4] Selesai.
echo.
echo ======================================================
echo  Restart Apache di server agar perubahan php.ini dipakai:
echo  Menu Laragon ^> Apache ^> Restart
echo.
echo  Cadangan php.ini: %REMOTE_INI%.bak
echo ======================================================
pause
