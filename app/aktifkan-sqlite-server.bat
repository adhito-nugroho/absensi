@echo off
REM =======================================================
REM  Skrip di sisi SERVER: aktifkan ekstensi SQLite di php.ini.
REM  Dipanggil oleh aktifkan-sqlite.bat lewat ssh.
REM
REM  Argumen: %1 = path php.ini
REM
REM  Memakai blok IF, bukan "&", karena cmd.exe memotong perintah pada
REM  tanda & sehingga langkah sesudahnya bisa tidak jalan.
REM =======================================================
setlocal enabledelayedexpansion

set "INI=%~1"

if not exist "%INI%" (
    echo [server] GAGAL: php.ini tidak ditemukan: %INI%
    exit /b 50
)

REM Lepas atribut read-only bila ada
attrib -R "%INI%" >nul 2>nul

if not exist "%INI%.bak" (
    copy /Y "%INI%" "%INI%.bak" >nul
    echo [server] Cadangan dibuat: %INI%.bak
) else (
    echo [server] Cadangan sudah ada: %INI%.bak ^(tidak ditimpa^)
)

echo [server] Mengaktifkan extension=pdo_sqlite dan extension=sqlite3 ...
powershell -NoProfile -Command "$p = '%INI%'; $c = Get-Content -LiteralPath $p -Raw; $c = $c -replace '(?m)^;extension=pdo_sqlite', 'extension=pdo_sqlite'; $c = $c -replace '(?m)^;extension=sqlite3', 'extension=sqlite3'; Set-Content -LiteralPath $p -Value $c -Encoding ASCII; Write-Host '[server] php.ini diperbarui'"

if errorlevel 1 (
    echo [server] GAGAL mengubah php.ini.
    exit /b 51
)

echo [server] Baris yang sekarang aktif:
findstr /B /C:"extension=pdo_sqlite" /C:"extension=sqlite3" "%INI%" 2>nul

exit /b 0
