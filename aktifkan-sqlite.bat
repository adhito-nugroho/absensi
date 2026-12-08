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

ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "copy /Y ""%REMOTE_INI%"" ""%REMOTE_INI%.bak"" >nul & %%SystemRoot%%\System32\attrib.exe -R %REMOTE_INI% >nul 2>nul & %%SystemRoot%%\System32\WindowsPowerShell\v1.0\powershell.exe -NoProfile -Command ""$p='%REMOTE_INI%'; $c=Get-Content -LiteralPath $p -Raw; $c=$c -replace '(?m)^;extension=pdo_sqlite','extension=pdo_sqlite'; $c=$c -replace '(?m)^;extension=sqlite3','extension=sqlite3'; Set-Content -LiteralPath $p -Value $c -Encoding ASCII; Write-Host 'php.ini diperbarui'"""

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
