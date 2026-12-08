@echo off
setlocal enabledelayedexpansion

:: =======================================================
:: ABSENSI — Kirim database SQLite lokal ke server
::
:: BERBEDA dengan proyek MySQL: di sini yang dikirim adalah BERKAS
:: database SQLite, bukan dump SQL.
::
:: PERINGATAN: perintah ini MENIMPA database di server.
:: Database server bisa berisi data yang lebih baru. Baca dulu
:: pilihan arah di bawah.
:: =======================================================

:: --- Database lokal (sumber) ---
set "DB_LOCAL=data\absensi.db"

:: --- SSH ke server (Cloudflare Tunnel) ---
set SERVER_USER=adit
set SERVER_IP=127.0.0.1
set SERVER_PORT=2222

:: --- Lokasi database di server (tujuan) ---
set "REMOTE_DIR=C:\laragon\www\website-cdk\absensi"
set "DB_REMOTE=%REMOTE_DIR%\data\absensi.db"

:: --- Berkas sementara di server ---
:: Memakai folder data di aplikasi, bukan C:\Windows\Temp yang butuh hak admin.
set "REMOTE_TEMP=%REMOTE_DIR%\data\_upload_absensi.db"

:: --- PHP lokal (untuk memeriksa isi database) ---
set "PHP_LOCAL=php"
where php >nul 2>nul
if errorlevel 1 (
    for /d %%P in (D:\laragon\bin\php\php-*) do set "PHP_LOCAL=%%P\php.exe"
)

echo ======================================================
echo  ABSENSI — SINKRONISASI DATABASE SQLITE
echo  Lokal  : %DB_LOCAL%
echo  Server : %DB_REMOTE%
echo ======================================================
echo.
echo    1 = LOKAL  -^> SERVER   (timpa database server)
echo    2 = SERVER -^> LOKAL    (ambil database server ke lokal)
echo    3 = Batal
echo.
echo  Pilih 2 bila server sudah punya data yang lebih baru.
echo.
set /p ARAH="Pilihan (1/2/3): "

if "%ARAH%"=="3" exit /b 0
if not "%ARAH%"=="1" if not "%ARAH%"=="2" (
    echo Pilihan tidak dikenal.
    pause
    exit /b 1
)

if "%ARAH%"=="1" goto kirim
if "%ARAH%"=="2" goto ambil

:: ------------------------------------------------------------------
:kirim
echo.
echo [1/3] Memeriksa berkas database lokal...
if not exist "%DB_LOCAL%" (
    echo [ERROR] Database lokal tidak ditemukan: %DB_LOCAL%
    echo Buka aplikasi lokal dan unggah CSV dulu, atau jalankan deploy-db
    echo setelah aplikasi lokal dipakai minimal sekali.
    pause
    exit /b 1
)

for %%A in ("%DB_LOCAL%") do set "SIZE=%%~zA"
if %SIZE% LSS 1000 (
    echo [ERROR] Berkas database terlalu kecil ^(%SIZE% byte^). Batal.
    pause
    exit /b 1
)
echo OK ^(%SIZE% byte^)

echo.
echo [2/3] Mengirim database ke server...
echo *(Jika diminta password SSH, masukkan password akun server)*
echo.
scp -P %SERVER_PORT% "%DB_LOCAL%" %SERVER_USER%@%SERVER_IP%:%REMOTE_TEMP:\=/%

if errorlevel 1 (
    echo.
    echo [ERROR] Gagal mengunggah database ke server.
    pause
    exit /b 1
)
echo Upload OK.

echo.
echo [3/3] Mengganti database di server (berkas lama dicadangkan)...
echo.
:: Skrip bantu dikirim lewat scp ke folder .deploy (di luar DEPLOY_PATHS),
:: supaya tidak tertimpa saat deploy kode berjalan.
set "RUN_DIR=%REMOTE_DIR%\.deploy"

ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "if not exist ""%RUN_DIR%"" mkdir ""%RUN_DIR%""" 2>nul
scp -P %SERVER_PORT% "app\pasang-database.bat" "%SERVER_USER%@%SERVER_IP%:%RUN_DIR:\=/%/pasang-database.bat"
if errorlevel 1 (
    echo [ERROR] Gagal mengirim skrip bantu ke server.
    echo Pastikan folder %REMOTE_DIR% sudah ada ^(jalankan setup-server.bat^).
    pause
    exit /b 1
)

ssh -p %SERVER_PORT% %SERVER_USER%@%SERVER_IP% "call ""%RUN_DIR%\pasang-database.bat"" ""%REMOTE_TEMP%"" ""%DB_REMOTE%"""

if errorlevel 1 (
    echo.
    echo [ERROR] Gagal memasang database di server.
    pause
    exit /b 1
)

echo.
echo ======================================================
echo  DATABASE LOKAL SUDAH DIKIRIM KE SERVER
echo  Cadangan berkas lama: %DB_REMOTE%.bak
echo  URL : http://localhost/website-cdk/absensi/
echo ======================================================
pause
exit /b 0

:: ------------------------------------------------------------------
:ambil
echo.
echo [1/3] Mengunduh database dari server...
echo *(Jika diminta password SSH, masukkan password akun server)*
echo.
scp -P %SERVER_PORT% %SERVER_USER%@%SERVER_IP%:%DB_REMOTE:\=/% "data\absensi_dari_server.db"

if errorlevel 1 (
    echo.
    echo [ERROR] Gagal mengunduh database dari server.
    echo Kemungkinan berkas belum ada di server.
    pause
    exit /b 1
)

for %%A in ("data\absensi_dari_server.db") do set "SIZE2=%%~zA"
if %SIZE2% LSS 1000 (
    echo [ERROR] Berkas hasil unduhan terlalu kecil ^(%SIZE2% byte^). Batal.
    del "data\absensi_dari_server.db" >nul 2>nul
    pause
    exit /b 1
)

REM Periksa apakah database server benar-benar berisi data. Database yang
REM hanya berisi skema (belum pernah diunggah CSV) akan menimpa data lokal
REM dengan kosong bila dipakai. Karena itu diperiksa dulu.
echo Memeriksa isi database server...

set "PEG_SERVER=0"
set "ABS_SERVER=0"
set "HASIL="
REM usebackq + backtick; path TANPA tanda kutip karena cmd memotongnya di
REM dalam for /f. Path relatif dipakai supaya tidak ada spasi.
for /f "usebackq delims=" %%N in (`"%PHP_LOCAL%" app\hitung-db.php data\absensi_dari_server.db`) do set "HASIL=%%N"
if not "%HASIL%"=="" (
    for /f "tokens=1,2" %%A in ("%HASIL%") do (
        set "PEG_SERVER=%%A"
        set "ABS_SERVER=%%B"
    )
)

echo   pegawai       : %PEG_SERVER%
echo   baris absensi : %ABS_SERVER%
echo.

if "%PEG_SERVER%"=="0" goto :server_kosong

echo Database server berisi data.
set "HASIL_LOKAL="
for /f "usebackq delims=" %%N in (`"%PHP_LOCAL%" app\hitung-db.php data\absensi.db`) do set "HASIL_LOKAL=%%N"
for /f "tokens=1,2" %%A in ("%HASIL_LOKAL%") do (
    set "PEG_LOKAL=%%A"
    set "ABS_LOKAL=%%B"
)
echo Database lokal sekarang: %PEG_LOKAL% pegawai, %ABS_LOKAL% baris.
echo.
goto :panduan_manual

:server_kosong
echo [PERINGATAN] Database server masih KOSONG ^(0 pegawai^).
echo.
echo Kemungkinan besar CSV belum pernah diunggah di server.
echo Menggunakan berkas ini akan menghapus data lokal Anda.
echo.
echo Berkas hasil unduhan tetap disimpan untuk pemeriksaan:
echo   data\absensi_dari_server.db
echo.

:panduan_manual
pause
echo.
echo ======================================================
echo  DATABASE SERVER SUDAH DIUNDUH
echo  Berkas: data\absensi_dari_server.db
echo ======================================================
echo.
echo Berkas LOKAL TIDAK ditimpa otomatis. Untuk memakainya:
echo   1. Tutup aplikasi lokal / hentikan Apache yang memakainya
echo   2. rename data\absensi.db data\absensi_lama.db
echo   3. rename data\absensi_dari_server.db data\absensi.db
echo.
exit /b 0
