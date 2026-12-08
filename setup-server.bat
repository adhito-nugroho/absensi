@echo off
setlocal enabledelayedexpansion

:: =======================================================
:: SETUP AWAL - Clone aplikasi Absensi ke server
:: JALANKAN SEKALI SAJA. Untuk update rutin pakai deploy-git.bat
:: Repository : https://github.com/adhito-nugroho/absensi.git
::
:: CATATAN: skrip ini sengaja TIDAK memakai pola "if ... & ..." karena
:: cmd.exe memotong perintah pada tanda & dan menghasilkan
:: "> was unexpected at this time".
:: =======================================================

set SERVER_USER=adit
set SERVER_IP=127.0.0.1
set SERVER_PORT=2222

set "REMOTE_DIR=C:\laragon\www\website-cdk\absensi"

set BRANCH=main
set "REPO_URL=https://github.com/adhito-nugroho/absensi.git"

set "REMOTE_GIT=C:\laragon\bin\git\cmd\git.exe"
set "REMOTE_PHP=C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe"
set "REMOTE_PHP_INI=C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.ini"

echo ======================================================
echo  ABSENSI - SETUP AWAL SERVER (Clone Repository)
echo  Repo   : %REPO_URL%
echo  Target : %REMOTE_DIR%
echo ======================================================
echo.
echo [PERINGATAN] Script ini dijalankan SEKALI SAJA.
echo Setelah ini, gunakan deploy-git.bat untuk update rutin.
echo.
pause

echo.
echo [1/4] Memeriksa kondisi direktori di server...
echo *(Jika diminta password SSH, masukkan password akun server)*
echo.

set "STATUS="
for /f "usebackq delims=" %%S in (`ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "if exist ""%REMOTE_DIR%\.git\"" (echo SUDAH_REPO) else (if exist ""%REMOTE_DIR%"" (echo ADA_TANPA_GIT) else (echo BELUM_ADA))"`) do set "STATUS=%%S"

echo Status: %STATUS%
echo.

if "%STATUS%"=="SUDAH_REPO" goto :sudah_repo
if "%STATUS%"=="ADA_TANPA_GIT" goto :ada_tanpa_git
if "%STATUS%"=="BELUM_ADA" goto :clone_baru

echo [ERROR] Tidak bisa memastikan status direktori di server.
echo Periksa koneksi SSH dan path %REMOTE_DIR%.
pause
exit /b 1

:: ------------------------------------------------------------------
:clone_baru
echo [2/4] Folder belum ada. Meng-clone repository...
echo *(Jika diminta login GitHub, masukkan Personal Access Token sebagai password)*
echo.

ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "%REMOTE_GIT% clone %REPO_URL% ""%REMOTE_DIR%"""

if errorlevel 1 (
    echo.
    echo [ERROR] Clone gagal.
    echo Kemungkinan penyebab:
    echo   - GitHub credentials tidak valid ^(gunakan Personal Access Token^)
    echo   - SSH tunnel Cloudflare tidak aktif
    echo   - Folder induk C:\laragon\www\website-cdk belum ada di server
    pause
    exit /b 1
)

echo Menyiapkan folder data...
ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "if not exist ""%REMOTE_DIR%\data"" mkdir ""%REMOTE_DIR%\data"""
echo Clone berhasil.
goto :cek_php

:: ------------------------------------------------------------------
:sudah_repo
echo [2/4] Folder sudah berisi repository git. Clone DILEWATI.
echo.
echo Aplikasi sudah pernah di-clone di server. Untuk memperbarui kode,
echo gunakan deploy-git.bat, bukan script ini.
echo.
set /p LANJUT="Tetap lanjut memeriksa prasyarat? (y/n): "
if /i not "%LANJUT%"=="y" exit /b 0
goto :cek_php

:: ------------------------------------------------------------------
:ada_tanpa_git
echo [2/4] PERINGATAN: folder SUDAH ADA tetapi BUKAN repository git.
echo.
echo Lokasi: %REMOTE_DIR%
echo.
echo Script ini TIDAK menghapus folder tersebut, karena bisa berisi data
echo atau berkas penting. Pilih tindakan:
echo.
echo   1 = Batal (periksa dulu isi folder secara manual)
echo   2 = Pindahkan folder lama ke nama cadangan, lalu clone baru
echo.
set /p PILIH="Pilihan (1/2): "
if not "%PILIH%"=="2" (
    echo Dibatalkan. Tidak ada yang diubah.
    pause
    exit /b 0
)

REM wmic sudah dihapus di Windows 11, jadi memakai PowerShell.
set "WAKTU="
for /f "usebackq delims=" %%D in (`powershell -NoProfile -Command "Get-Date -Format yyyyMMddHHmmss"`) do set "WAKTU=%%D"
if "%WAKTU%"=="" set "WAKTU=00000000000000"
set "CADANGAN=%REMOTE_DIR%_lama_%WAKTU%"

echo.
echo Memindahkan folder lama ke: %CADANGAN%
ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "move ""%REMOTE_DIR%"" ""%CADANGAN%"""

if errorlevel 1 (
    echo.
    echo [ERROR] Gagal memindahkan folder lama. Tidak ada yang diubah.
    echo Kemungkinan folder sedang dipakai Apache.
    pause
    exit /b 1
)

echo Folder lama dipindahkan. Sekarang meng-clone...
ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "%REMOTE_GIT% clone %REPO_URL% ""%REMOTE_DIR%"""

if errorlevel 1 (
    echo.
    echo [ERROR] Clone gagal. Folder lama Anda tetap ada di:
    echo   %CADANGAN%
    pause
    exit /b 1
)

ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "if not exist ""%REMOTE_DIR%\data"" mkdir ""%REMOTE_DIR%\data"""
echo Clone berhasil. Folder lama tersimpan di %CADANGAN%
goto :cek_php

:: ------------------------------------------------------------------
:cek_php
echo.
echo [3/4] Memeriksa ekstensi PHP di server...
echo.
echo PENTING: aplikasi ini butuh ekstensi pdo_sqlite.
echo Di Laragon 8.1 ekstensi itu biasanya masih dikomentari di php.ini.
echo.

ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "%REMOTE_PHP% -r ""echo 'versi PHP  : ', PHP_VERSION, PHP_EOL; echo 'pdo_sqlite : ', in_array('sqlite', PDO::getAvailableDrivers()) ? 'AKTIF' : 'BELUM AKTIF', PHP_EOL; echo 'zip        : ', class_exists('ZipArchive') ? 'AKTIF' : 'BELUM AKTIF', PHP_EOL;"""

echo.
echo [4/4] Selesai.
echo.
echo ======================================================
echo  SETUP AWAL SELESAI
echo ======================================================
echo.
echo LANGKAH SELANJUTNYA:
echo.
echo  1. Bila pdo_sqlite BELUM AKTIF, jalankan: aktifkan-sqlite.bat
echo     lalu restart Apache di server ^(menu Laragon - Apache - Restart^).
echo.
echo  2. Buka aplikasi di server:
echo     http://localhost/website-cdk/absensi/
echo.
echo  3. Unggah CSV lewat halaman Beranda. Database dibuat otomatis.
echo.
echo  4. Untuk update kode berikutnya, pakai: deploy-git.bat
echo.
pause
exit /b 0
