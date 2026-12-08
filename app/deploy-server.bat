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

REM --- 5. Rapikan HEAD lebih dulu, baru ref lokal ---
REM
REM Urutan penting: pada clone baru, HEAD bisa menunjuk branch yang belum ada
REM (mis. refs/heads/master). Perintah "update-ref" akan menolak dengan
REM "Refusing to point HEAD outside of refs/" bila HEAD belum valid, jadi
REM HEAD diperbaiki lebih dulu.
REM
REM HEAD dibaca langsung dari berkas, bukan lewat "git symbolic-ref", karena
REM perintah itu mencetak "fatal: Refusing to point HEAD outside of refs/"
REM pada clone baru dan membuat output deploy terlihat gagal.
set "CURRENT_HEAD=_belum_ada_"
if exist "%REMOTE_DIR%\.git\HEAD" (
    for /f "usebackq delims=" %%H in ("%REMOTE_DIR%\.git\HEAD") do (
        set "HEADLINE=%%H"
        if "!HEADLINE:~0,16!"=="ref: refs/heads/" set "CURRENT_HEAD=!HEADLINE:~16!"
    )
)

if not "%CURRENT_HEAD%"=="%BRANCH%" (
    echo ref: refs/heads/%BRANCH%>"%REMOTE_DIR%\.git\HEAD"
    if "%CURRENT_HEAD%"=="_belum_ada_" (
        echo [server] HEAD dibuat menunjuk branch %BRANCH%
    ) else (
        echo [server] HEAD diarahkan ke branch %BRANCH% ^(sebelumnya: %CURRENT_HEAD%^)
    )
)

REM Baru sekarang ref lokal disamakan dengan origin.
"%GIT%" -C "%REMOTE_DIR%" update-ref "refs/heads/%BRANCH%" "origin/%BRANCH%" >nul 2>nul

REM --- 6. Laporkan hasil ---
"%GIT%" -C "%REMOTE_DIR%" rev-parse --verify HEAD >nul 2>nul
if errorlevel 1 (
    echo [server] Deploy selesai ^(HEAD belum valid, tapi berkas sudah diperbarui^)
) else (
    for /f "delims=" %%C in ('""%GIT%" -C "%REMOTE_DIR%" rev-parse --short HEAD"') do set "COMMIT=%%C"
    echo [server] Deploy selesai pada commit !COMMIT!
)

exit /b 0
