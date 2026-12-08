@echo off
setlocal enabledelayedexpansion

:: =======================================================
:: SETUP LOKAL — jadikan folder ini repository git
:: dan hubungkan ke GitHub. JALANKAN SEKALI SAJA.
:: Repository : https://github.com/adhito-nugroho/absensi.git
:: =======================================================

set "REPO_URL=https://github.com/adhito-nugroho/absensi.git"
set BRANCH=main

echo ======================================================
echo  ABSENSI — SETUP REPOSITORY LOKAL
echo  Repo : %REPO_URL%
echo ======================================================
echo.

if exist ".git\" (
    echo [INFO] Folder ini sudah repository git.
    echo        Tidak ada yang perlu dilakukan.
    echo.
    git remote -v
    pause
    exit /b 0
)

echo [1/5] Inisialisasi repository...
git init -b %BRANCH%
if errorlevel 1 (
    echo [ERROR] git init gagal.
    pause
    exit /b 1
)

echo.
echo [2/5] Menambahkan remote origin...
git remote add origin %REPO_URL%
if errorlevel 1 (
    echo [ERROR] gagal menambah remote.
    pause
    exit /b 1
)

echo.
echo [3/5] Memeriksa berkas yang akan di-commit...
echo.
echo Berkas di bawah ini TIDAK akan masuk (lihat .gitignore):
echo   - data\*.db        (database berisi data pribadi pegawai)
echo   - data\*.csv       (CSV mentah dari aplikasi absen)
echo   - data\unggahan\   (berkas unggahan)
echo   - node_modules\    (dependensi build CSS)
echo.
echo Daftar berkas yang AKAN di-commit:
echo.
git add -A --dry-run 2>nul | findstr /V /C:"data/" | more +0

echo.
pause

echo.
echo [4/5] Menambahkan berkas dan commit pertama...
git add -A
git commit -m "Initial commit: aplikasi rekap absensi CDP Bojonegoro (PHP + SQLite)"
if errorlevel 1 (
    echo.
    echo [ERROR] Commit gagal. Pastikan git user.name dan user.email sudah diatur:
    echo   git config --global user.name "Nama"
    echo   git config --global user.email "email@contoh.com"
    pause
    exit /b 1
)

echo.
echo [5/5] Push ke GitHub...
echo *(Jika diminta login, masukkan Personal Access Token sebagai password)*
echo.
git push -u origin %BRANCH%
if errorlevel 1 (
    echo.
    echo [ERROR] Push gagal.
    echo   - Pastikan repo %REPO_URL% sudah dibuat di GitHub
    echo   - Gunakan Personal Access Token, bukan password akun
    pause
    exit /b 1
)

echo.
echo ======================================================
echo  REPOSITORY LOKAL SIAP
echo  Langkah berikutnya:
echo    1. setup-server.bat   (sekali, clone ke server)
echo    2. deploy-git.bat     (setiap kali update kode)
echo ======================================================
pause
