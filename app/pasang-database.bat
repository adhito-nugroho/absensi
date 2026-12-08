@echo off
REM =======================================================
REM  Skrip di sisi SERVER: pasang database hasil unggahan.
REM  Dipanggil oleh deploy-db.bat lewat ssh.
REM
REM  Argumen: %1 = berkas sementara, %2 = database tujuan
REM
REM  Memakai blok IF, bukan "&", karena cmd.exe memotong perintah
REM  pada tanda & sehingga langkah sesudahnya bisa tidak jalan.
REM =======================================================
setlocal

set "TEMP_DB=%~1"
set "TUJUAN=%~2"

if not exist "%TEMP_DB%" (
    echo [server] GAGAL: berkas unggahan tidak ditemukan: %TEMP_DB%
    exit /b 40
)

if not exist "%TUJUAN%\.." (
    mkdir "%~dp2" 2>nul
)

if exist "%TUJUAN%" (
    copy /Y "%TUJUAN%" "%TUJUAN%.bak" >nul
    echo [server] Cadangan dibuat: %TUJUAN%.bak
)

move /Y "%TEMP_DB%" "%TUJUAN%" >nul
if errorlevel 1 (
    echo [server] GAGAL memindahkan database ke %TUJUAN%
    exit /b 41
)

echo [server] Database dipasang: %TUJUAN%
exit /b 0
