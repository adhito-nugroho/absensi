@echo off
setlocal enabledelayedexpansion

:: =======================================================
:: SETUP AWAL — Clone aplikasi Absensi ke server
:: JALANKAN SEKALI SAJA. Untuk update rutin pakai deploy-git.bat
:: Repository : https://github.com/adhito-nugroho/absensi.git
:: =======================================================

:: --- SSH ke server (Cloudflare Tunnel) ---
set SERVER_USER=adit
set SERVER_IP=127.0.0.1
set SERVER_PORT=2222

:: --- Direktori aplikasi di server ---
:: Aplikasi ini adalah SUBFOLDER dari website induk.
set "REMOTE_DIR=C:\laragon\www\website-cdk\absensi"

:: --- Branch & repo ---
set BRANCH=main
set "REPO_URL=https://github.com/adhito-nugroho/absensi.git"

:: --- Path binary di server (Windows Laragon) ---
set "REMOTE_GIT=C:\laragon\bin\git\cmd\git.exe"
set "REMOTE_PHP=C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe"
set "REMOTE_PHP_INI=C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.ini"

echo ======================================================
echo  ABSENSI — SETUP AWAL SERVER (Clone Repository)
echo  Repo   : %REPO_URL%
echo  Target : %REMOTE_DIR%
echo ======================================================
echo.
echo [PERINGATAN] Script ini dijalankan SEKALI SAJA.
echo Setelah ini, gunakan deploy-git.bat untuk update rutin.
echo.
pause

echo.
echo [1/3] Mengecek direktori di server...
ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "if exist \"%REMOTE_DIR%\" echo SUDAH_ADA"

echo.
echo [2/3] Membuat folder data dan meng-clone repository...
echo *(Jika diminta login GitHub, masukkan Personal Access Token sebagai password)*
echo.

ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% ^
    "if not exist \"%REMOTE_DIR%\" mkdir \"%REMOTE_DIR%\" & %REMOTE_GIT% clone %REPO_URL% \"%REMOTE_DIR%\""

if errorlevel 1 (
    echo.
    echo [ERROR] Clone gagal!
    echo Kemungkinan penyebab:
    echo   - Direktori %REMOTE_DIR% sudah ada (hapus dulu)
    echo   - GitHub credentials tidak valid (pakai Personal Access Token)
    echo   - SSH tunnel Cloudflare tidak aktif
    pause
    exit /b 1
)

echo Clone berhasil.

echo.
echo [3/3] Memeriksa ekstensi PHP di server...
echo.
echo PENTING: aplikasi ini butuh ekstensi pdo_sqlite.
echo Di Laragon 8.1 ekstensi itu biasanya masih dikomentari di php.ini.
echo.
ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "%REMOTE_PHP% -r \"echo 'pdo_sqlite: ', in_array('sqlite', PDO::getAvailableDrivers()) ? 'AKTIF' : 'BELUM AKTIF', PHP_EOL;\""

echo.
echo ======================================================
echo  SETUP AWAL SELESAI
echo ======================================================
echo.
echo LANGKAH MANUAL YANG MASIH PERLU DILAKUKAN DI SERVER:
echo.
echo  1. Aktifkan ekstensi SQLite di php.ini server:
echo     %REMOTE_PHP_INI%
echo     Cari dan hapus titik-koma pada dua baris ini:
echo         ;extension=pdo_sqlite   -^>   extension=pdo_sqlite
echo         ;extension=sqlite3     -^>   extension=sqlite3
echo     Lalu restart Apache dari menu Laragon.
echo     (Bisa otomatis lewat: aktifkan-sqlite.bat)
echo.
echo  2. Pastikan folder data/ bisa ditulis oleh Apache.
echo     Folder data/ dibuat otomatis saat aplikasi pertama kali dibuka.
echo.
echo  3. Buka aplikasi di server:
echo     http://localhost/website-cdk/absensi/
echo.
echo  4. Unggah CSV lewat halaman Beranda. Database dibuat otomatis.
echo.
pause
