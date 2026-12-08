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

REM %~1 membuang tanda kutip pembungkus. Jika pemanggil mengirim path yang
REM sudah dibungkus tanda kutip ganda ("" "C:\path" "" lewat ssh), sisa
REM tanda kutip bisa ikut terbawa. Baris di bawah membersihkannya.
set "REMOTE_DIR=%~1"
set "REMOTE_DIR=%REMOTE_DIR:"=%"
set "BRANCH=%~2"
set "BRANCH=%BRANCH:"=%"
set "GIT=%~3"
set "GIT=%GIT:"=%"
shift
shift
shift

if "%REMOTE_DIR%"=="" (
    echo [server] GAGAL: argumen direktori kosong.
    exit /b 19
)

set "DEPLOY_PATHS="
:loop
if "%~1"=="" goto done
set "ARG=%~1"
set "ARG=%ARG:"=%"
set "DEPLOY_PATHS=!DEPLOY_PATHS! !ARG!"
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

REM --- 4. Update kode dengan reset hard ke origin ---
REM
REM Strategi: reset hard ke origin/<branch> supaya SEMUA file kode
REM selalu sinkron. Folder data/ aman karena ada di .gitignore dan
REM tidak pernah di-track git, sehingga reset tidak menyentuhnya.
REM
REM Lebih andal dari "checkout -- <path>" yang bisa gagal bila daftar
REM path terlalu panjang atau ada karakter khusus di Windows CMD.
"%GIT%" -C "%REMOTE_DIR%" fetch origin %BRANCH%
if errorlevel 1 (
    echo [server] GAGAL: git fetch.
    exit /b 21
)

"%GIT%" -C "%REMOTE_DIR%" reset --hard "origin/%BRANCH%"
if errorlevel 1 (
    echo [server] GAGAL: git reset --hard.
    exit /b 23
)

"%GIT%" -C "%REMOTE_DIR%" clean -fd --exclude=data/ --exclude=.deploy/
if errorlevel 1 (
    echo [server] PERINGATAN: git clean gagal, lanjutkan.
)

REM --- 5. Laporkan hasil ---
for /f "delims=" %%C in ('""%GIT%" -C "%REMOTE_DIR%" rev-parse --short HEAD"') do set "COMMIT=%%C"
echo [server] Deploy selesai pada commit !COMMIT!

exit /b 0
