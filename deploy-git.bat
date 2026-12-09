@echo off
setlocal enabledelayedexpansion

:: =======================================================
:: DEPLOY KODE — Rekap Absensi CDK Bojonegoro
:: Alur: Lokal -> GitHub (origin/main) -> Server (via SSH)
:: =======================================================

:: --- SSH ke server (Cloudflare Tunnel) ---
set SERVER_USER=adit
set SERVER_IP=127.0.0.1
set SERVER_PORT=2222

:: --- Lokasi repo & git di server ---
set "REMOTE_DIR=C:\laragon\www\website-cdk\absensi"
set "REMOTE_GIT=C:\laragon\bin\git\cmd\git.exe"
set BRANCH=main
set "APP_URL=http://localhost/website-cdk/absensi/"

echo ======================================================
echo  DEPLOY ABSENSI (Lokal -^> GitHub -^> Server)
echo  Branch : %BRANCH%
echo  Server : %SERVER_USER%@%SERVER_IP%:%SERVER_PORT%
echo ======================================================
echo.

if not exist ".git\" (
    echo [ERROR] Folder ini belum menjadi repository git.
    echo Jalankan sekali: setup-lokal.bat
    pause
    exit /b 1
)

:: -------------------------------------------------------
:: [1/2] Sinkronkan perubahan lokal ke GitHub
:: -------------------------------------------------------
echo [1/2] Sinkronkan lokal ke GitHub...
echo.

git add .
git diff --cached --quiet
if errorlevel 1 (
    echo Perubahan yang akan di-commit:
    git diff --cached --name-status
    echo.
    set /p msg="Pesan commit (Enter = 'update aplikasi absensi'): "
    if "!msg!"=="" set "msg=update aplikasi absensi"

    git commit -m "!msg!"
    if errorlevel 1 (
        echo.
        echo [ERROR] Gagal git commit.
        pause
        exit /b 1
    )
) else (
    echo Tidak ada perubahan lokal baru; lanjut push ke GitHub...
)

git push origin %BRANCH%
if errorlevel 1 (
    echo.
    echo [ERROR] Gagal git push ke origin/%BRANCH%.
    echo Cek koneksi/login GitHub, atau tarik update dulu: git pull --rebase origin %BRANCH%
    pause
    exit /b 1
)

echo.
echo [OK] GitHub sinkron.

:: -------------------------------------------------------
:: [2/2] Sinkronkan GitHub ke server (1 kali SSH)
:: Folder data/ di-ignore git dan dikecualikan dari clean
:: sehingga database SQLite di server tidak tersentuh.
:: -------------------------------------------------------
echo.
echo [2/2] Sinkronkan GitHub ke server...
echo *(Masukkan password SSH jika diminta)*
echo.

ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% ^
    "%REMOTE_GIT% config --global --add safe.directory %REMOTE_DIR:\=/% & del /F /Q %REMOTE_DIR%\.git\index.lock 2>nul & %REMOTE_GIT% -C %REMOTE_DIR% fetch origin %BRANCH% && %REMOTE_GIT% -C %REMOTE_DIR% reset --hard origin/%BRANCH% && %REMOTE_GIT% -C %REMOTE_DIR% clean -fd --exclude=data/ && %REMOTE_GIT% -C %REMOTE_DIR% log -1 --oneline"

if errorlevel 1 (
    echo.
    echo [ERROR] Gagal menyinkronkan server.
    echo Pastikan SSH tunnel aktif dan %REMOTE_DIR% sudah di-clone ^(setup-server.bat^).
    pause
    exit /b 1
)

echo.
echo ======================================================
echo  SELESAI — Kode lokal, GitHub, dan server sudah sinkron.
echo  URL : %APP_URL%
echo ======================================================
echo  Catatan: data\*.db tidak ikut disentuh ^(gunakan deploy-db.bat untuk DB^).
echo.
pause
