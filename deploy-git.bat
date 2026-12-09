@echo off
setlocal enabledelayedexpansion

:: =======================================================
:: DEPLOY KODE - Rekap Absensi CDK Bojonegoro
:: Alur: Lokal -> GitHub -> Server (via SSH)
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

if not exist ".git\" (
    echo [ERROR] Folder ini belum repository git. Jalankan setup-lokal.bat.
    pause
    exit /b 1
)

:: -------------------------------------------------------
:: [1/2] Lokal -> GitHub
:: -------------------------------------------------------
echo.
echo [1/2] Kirim perubahan ke GitHub...

git add -A
git diff --cached --quiet
if errorlevel 1 (
    git diff --cached --name-status
    echo.
    set "msg=update aplikasi absensi"
    set /p "msg=Pesan commit (Enter = 'update aplikasi absensi'): "
    for /f "tokens=* delims= " %%A in ("!msg!") do set "msg=%%A"
    if "!msg!"=="" set "msg=update aplikasi absensi"
    git commit -m "!msg!"
    if errorlevel 1 goto gagal
) else (
    echo Tidak ada perubahan lokal baru.
)

git push origin %BRANCH%
if errorlevel 1 goto gagal
echo [OK] GitHub sinkron.

:: -------------------------------------------------------
:: [2/2] GitHub -> Server
:: data/ di-ignore git dan dikecualikan dari clean, jadi
:: database SQLite di server tidak tersentuh.
:: -------------------------------------------------------
echo.
echo [2/2] Tarik kode di server...
echo *(Masukkan password SSH jika diminta)*
echo.

ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% ^
    "%REMOTE_GIT% config --global --add safe.directory %REMOTE_DIR:\=/% & del /F /Q %REMOTE_DIR%\.git\index.lock 2>nul & %REMOTE_GIT% -C %REMOTE_DIR% fetch origin %BRANCH% && %REMOTE_GIT% -C %REMOTE_DIR% reset --hard origin/%BRANCH% && %REMOTE_GIT% -C %REMOTE_DIR% clean -fd --exclude=data/ && %REMOTE_GIT% -C %REMOTE_DIR% log -1 --oneline"

if errorlevel 1 goto gagal

echo.
echo ======================================================
echo  SELESAI - Lokal, GitHub, dan server sudah sinkron.
echo  URL : %APP_URL%
echo ======================================================
echo  Catatan: data\*.db tidak disentuh (pakai deploy-db.bat untuk DB).
echo.
pause
exit /b 0

:gagal
echo.
echo [ERROR] Deploy gagal. Baca pesan di atas.
echo   - Push gagal : cek koneksi/login GitHub, atau git pull --rebase origin %BRANCH%
echo   - Server gagal: pastikan SSH tunnel aktif dan %REMOTE_DIR% sudah di-clone
echo.
pause
exit /b 1
