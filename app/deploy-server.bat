@echo off
REM =======================================================
REM  Skrip deploy di sisi SERVER (dijalankan lewat ssh).
REM
REM  Kenapa dipisah ke berkas: perintah panjang satu baris di cmd.exe
REM  mudah rusak karena karakter &&, &, dan tanda kutip. Berkas ini
REM  dijalankan di server, sehingga tidak ada masalah parsing.
REM
REM  Argumen:
REM    %1 = direktori aplikasi
REM    %2 = branch
REM    %3 = path git.exe
REM    %4.. = daftar path yang di-checkout
REM =======================================================
setlocal enabledelayedexpansion

set "REMOTE_DIR=%~1"
set "BRANCH=%~2"
set "GIT=%~3"
shift
shift
shift

set "DEPLOY_PATHS="
:loop
if "%~1"=="" goto done
set "DEPLOY_PATHS=!DEPLOY_PATHS! %1"
shift
goto loop
:done

echo [server] Direktori : %REMOTE_DIR%
echo [server] Branch    : %BRANCH%

REM --- 1. Tandai direktori aman untuk git ---
"%GIT%" config --global --add safe.directory "%REMOTE_DIR%" >nul 2>nul

REM --- 2. Bersihkan index.lock yang mungkin tertinggal ---
if exist "%REMOTE_DIR%\.git\index.lock" (
    attrib -R -S -H "%REMOTE_DIR%\.git\index.lock" >nul 2>nul
    del /F /Q "%REMOTE_DIR%\.git\index.lock" >nul 2>nul
    echo [server] index.lock dibersihkan
)

if not exist "%REMOTE_DIR%\.git\" (
    echo [server] GAGAL: %REMOTE_DIR% bukan repository git.
    echo [server] Jalankan setup-server.bat lebih dulu.
    exit /b 20
)

REM --- 3. Fetch ---
"%GIT%" -C "%REMOTE_DIR%" fetch origin %BRANCH%
if errorlevel 1 (
    echo [server] GAGAL: git fetch.
    exit /b 21
)

"%GIT%" -C "%REMOTE_DIR%" rev-parse --verify "origin/%BRANCH%" >nul 2>nul
if errorlevel 1 (
    echo [server] GAGAL: origin/%BRANCH% tidak ditemukan setelah fetch.
    exit /b 22
)

REM --- 4. Checkout hanya path kode ---
REM
REM Tidak memakai "read-tree HEAD" karena pada clone baru HEAD bisa belum
REM menunjuk commit valid ("Not a valid object name HEAD"), sehingga seluruh
REM rantai perintah ikut gagal. read-tree origin/<branch> aman di semua
REM kondisi dan hanya menyentuh index, bukan berkas kerja.
"%GIT%" -C "%REMOTE_DIR%" read-tree "origin/%BRANCH%" >nul 2>nul
if errorlevel 1 echo [server] PERINGATAN: read-tree gagal, index dibiarkan apa adanya.

"%GIT%" -C "%REMOTE_DIR%" checkout "origin/%BRANCH%" -- !DEPLOY_PATHS!
if errorlevel 1 (
    echo [server] GAGAL: checkout path kode.
    exit /b 23
)

REM --- 5. Rapikan ref lokal dan HEAD ---
"%GIT%" -C "%REMOTE_DIR%" update-ref "refs/heads/%BRANCH%" "origin/%BRANCH%" >nul 2>nul

REM Clone baru kadang punya HEAD menunjuk branch lain (mis. master) yang belum
REM ada. Arahkan HEAD ke branch yang di-deploy supaya perintah git berikutnya
REM tidak gagal.
set "CURRENT_HEAD="
for /f "delims=" %%H in ('""%GIT%" -C "%REMOTE_DIR%" symbolic-ref --short HEAD 2^>nul"') do set "CURRENT_HEAD=%%H"

if not "%CURRENT_HEAD%"=="%BRANCH%" (
    "%GIT%" -C "%REMOTE_DIR%" symbolic-ref HEAD "refs/heads/%BRANCH%" >nul 2>nul
    echo [server] HEAD diarahkan ke branch %BRANCH% ^(sebelumnya: %CURRENT_HEAD%^)
)

REM --- 6. Laporkan hasil ---
"%GIT%" -C "%REMOTE_DIR%" rev-parse --verify HEAD >nul 2>nul
if errorlevel 1 (
    echo [server] Deploy selesai ^(HEAD belum valid, tapi berkas sudah diperbarui^)
) else (
    for /f "delims=" %%C in ('""%GIT%" -C "%REMOTE_DIR%" rev-parse --short HEAD"') do set "COMMIT=%%C"
    echo [server] Deploy selesai pada commit !COMMIT!
)

exit /b 0
