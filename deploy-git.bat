@echo off
setlocal enabledelayedexpansion

:: =======================================================
:: KONFIGURASI — ABSENSI (Rekap Absensi CDK Bojonegoro)
:: Repository : https://github.com/adhito-nugroho/absensi.git
:: =======================================================

:: --- SSH ke server (Cloudflare Tunnel) ---
set SERVER_USER=adit
set SERVER_IP=127.0.0.1
set SERVER_PORT=2222

:: --- Direktori aplikasi di server ---
:: Aplikasi ini adalah SUBFOLDER dari website induk (website-cdk).
:: Karena itu .htaccess aplikasi harus tidak mengganggu website induk.
set "REMOTE_DIR=C:\laragon\www\website-cdk\absensi"

:: --- Branch yang di-deploy ---
set BRANCH=main

:: --- URL aplikasi di server ---
set "APP_URL=http://localhost/website-cdk/absensi/"

:: --- Path binary di server (Windows Laragon) ---
set "REMOTE_GIT=C:\laragon\bin\git\cmd\git.exe"
set "REMOTE_PHP=C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe"

echo ======================================================
echo  ABSENSI ^| Rekap Absensi CDK Bojonegoro
echo  Repo   : https://github.com/adhito-nugroho/absensi.git
echo  Branch : %BRANCH%
echo ======================================================
echo.

:: --- Cek repo git lokal ---
if not exist ".git\" (
    echo [ERROR] Folder ini belum menjadi repository git.
    echo Jalankan sekali: setup-lokal.bat
    pause
    exit /b 1
)

:: 1. Commit lokal (jika ada perubahan) lalu push ke GitHub
echo [1/3] Mendorong perubahan lokal ke GitHub...
echo.

git add .

set "NEED_COMMIT=0"
for /f %%i in ('git diff --cached --name-only') do set "NEED_COMMIT=1"

if "!NEED_COMMIT!"=="0" (
    echo Tidak ada perubahan lokal yang perlu di-commit.
    echo Melanjutkan push/pull...
) else (
    echo Perubahan yang akan di-commit:
    git diff --cached --name-status
    echo.
    set /p msg="Masukkan pesan commit (Enter = 'update aplikasi absensi'): "
    if "!msg!"=="" set "msg=update aplikasi absensi"

    git commit -m "!msg!"
    if errorlevel 1 (
        echo.
        echo [ERROR] Gagal melakukan git commit!
        pause
        exit /b 1
    )
)

git push origin %BRANCH%
if errorlevel 1 (
    echo.
    echo [ERROR] Gagal git push ke GitHub!
    echo Pastikan Anda sudah login dan remote sudah benar:
    echo   git remote -v
    pause
    exit /b 1
)

echo Push berhasil.

:: 2. Deploy kode ke server via SSH.
::
:: CATATAN PENTING untuk aplikasi ini:
::  - data/ SENGAJA TIDAK di-checkout, supaya database SQLite dan berkas
::    unggahan di server tidak pernah terhapus atau tertimpa. Data absensi
::    adalah data milik kantor, bukan bagian dari kode.
::  - .htaccess ikut di-deploy karena melindungi database dari unduhan.
echo.
echo [2/3] Mengunduh dan menimpa update kode ke server...
echo *(Jika diminta password SSH, masukkan password akun server)*
echo.
echo CATATAN: folder data\ di server tidak disentuh (database aman).
echo.

:: Path yang di-deploy. data/ dan node_modules/ TIDAK termasuk.
::
:: PENTING: jangan menaruh path yang tidak ada di repository. Satu path saja
:: yang tidak dikenal git akan membuat SELURUH perintah checkout gagal.
set "DEPLOY_PATHS=app assets views src tests index.php cek-aset.php README.md .htaccess .gitignore package.json package-lock.json deploy-git.bat deploy-db.bat setup-server.bat setup-lokal.bat aktifkan-sqlite.bat cek-server.bat"

:: ------------------------------------------------------------------
:: Skrip bantu DIKIRIM ke server lewat scp sebelum dijalankan.
::
:: Kenapa tidak dipanggil langsung dari app\? Karena app\ ikut di-checkout
:: oleh skrip itu sendiri. Saat checkout menimpa deploy-server.bat yang
:: sedang berjalan, cmd.exe langsung berhenti dan sisa perintah tidak
:: pernah dieksekusi. Dengan menyalin ke lokasi di luar DEPLOY_PATHS,
:: skrip yang berjalan tidak pernah tertimpa.
:: ------------------------------------------------------------------
set "RUN_DIR=%REMOTE_DIR%\.deploy"
set "RUN_SCRIPT=%RUN_DIR%\deploy-server.bat"

echo [2/3] Mengirim skrip deploy ke server...
ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "if not exist ""%RUN_DIR%"" mkdir ""%RUN_DIR%""" 2>nul

scp -P %SERVER_PORT% "app\deploy-server.bat" "%SERVER_USER%@%SERVER_IP%:%RUN_DIR:\=/%/deploy-server.bat"
if errorlevel 1 (
    echo.
    echo [ERROR] Gagal mengirim skrip deploy ke server.
    echo.
    echo Kemungkinan penyebab dan solusinya:
    echo   1. Folder aplikasi belum ada di server
    echo      -^> Jalankan setup-server.bat SEKALI.
    echo   2. Folder ada tapi bukan repository git
    echo      -^> Jalankan setup-server.bat, pilih opsi pindahkan ke cadangan.
    echo   3. SSH tunnel Cloudflare tidak aktif
    echo      -^> Pastikan tunnel jalan dan port %SERVER_PORT% bisa dihubungi.
    echo.
    pause
    exit /b 1
)
echo.

ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% ^
    "call ""%RUN_SCRIPT%"" ""%REMOTE_DIR%"" ""%BRANCH%"" ""%REMOTE_GIT%"" %DEPLOY_PATHS%"

if errorlevel 1 (
    echo.
    echo [ERROR] Deploy kode di server gagal.
    echo Kode keluar: %errorlevel%
    echo.
    echo Bila pesan menyebut "not a git repository" atau "Jalankan setup-server.bat",
    echo berarti aplikasi belum di-clone di server. Jalankan setup-server.bat dulu.
    pause
    exit /b 1
)

echo Deploy kode berhasil.

:: 3. Pastikan folder data/ ada dan skema database siap
echo.
echo [3/3] Menyiapkan folder data dan memeriksa aplikasi di server...
echo.

ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "if not exist ""%REMOTE_DIR%\data"" mkdir ""%REMOTE_DIR%\data"""

:: Skema dibuat otomatis oleh aplikasi. Skrip server ini memastikan skema
:: dan data awal (jadwal, aturan ijin, bobot disiplin) siap, tanpa menyentuh
:: data absensi yang sudah ada.
::
:: Skrip ini juga dikirim lewat scp, bukan dipanggil dari app\, dengan alasan
:: yang sama seperti deploy-server.bat di atas.
scp -P %SERVER_PORT% "app\siapkan-skema.bat" "%SERVER_USER%@%SERVER_IP%:%RUN_DIR:\=/%/siapkan-skema.bat"
ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "call ""%RUN_DIR%\siapkan-skema.bat"" ""%REMOTE_DIR%"" ""%REMOTE_PHP%"""

if errorlevel 1 (
    echo.
    echo [PERINGATAN] Pemeriksaan aplikasi gagal.
    echo Kemungkinan ekstensi pdo_sqlite belum aktif di php.ini server.
    echo Jalankan: aktifkan-sqlite.bat
    echo Atau buka di browser: %APP_URL%
)

echo.
echo ======================================================
echo  DEPLOYMENT SELESAI
echo  URL : %APP_URL%
echo ======================================================
echo.
echo Yang TIDAK ikut ter-deploy (sengaja):
echo   - data\*.db   : database SQLite di server (data kantor)
echo   - data\unggahan\ : berkas CSV yang sudah diunggah
echo.
echo Untuk memindahkan database dari lokal ke server,
echo gunakan: deploy-db.bat
echo.
pause
