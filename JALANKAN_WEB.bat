@echo off
title Menjalankan Server SIM UKM Olahraga Polinela
color 0A

echo ==============================================================
echo   SISTEM INFORMASI MANAJEMEN UKM OLAHRAGA - POLINELA (2026)
echo ==============================================================
echo.

set "XAMPP_PATH="
if exist "D:\xampp\htdocs" set "XAMPP_PATH=D:\xampp"
if exist "C:\xampp\htdocs" set "XAMPP_PATH=C:\xampp"

if not "%XAMPP_PATH%"=="" (
    echo [1/3] Lokasi XAMPP terdeteksi di: %XAMPP_PATH%
    echo [2/3] Memeriksa status Apache dan MySQL...

    tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL | find /I /N "httpd.exe">NUL
    if "%ERRORLEVEL%"=="1" (
        echo       Menyalakan Apache Web Server...
        powershell -NoProfile -Command "Start-Process -FilePath '%XAMPP_PATH%\apache\bin\httpd.exe' -WorkingDirectory '%XAMPP_PATH%\apache' -WindowStyle Hidden"
    ) else (
        echo       [OK] Apache sudah aktif.
    )

    tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I /N "mysqld.exe">NUL
    if "%ERRORLEVEL%"=="1" (
        echo       Menyalakan MySQL Database Server...
        powershell -NoProfile -Command "Start-Process -FilePath '%XAMPP_PATH%\mysql\bin\mysqld.exe' -ArgumentList '--defaults-file=\"%XAMPP_PATH%\mysql\bin\my.ini\" --standalone' -WorkingDirectory '%XAMPP_PATH%\mysql' -WindowStyle Hidden"
    ) else (
        echo       [OK] MySQL sudah aktif.
    )

    echo       Menunggu database siap...
    timeout /t 3 /nobreak >nul

    for %%I in ("%~dp0.") do set "APP_DIR=%%~nxI"
    set "APP_URL=http://localhost/%APP_DIR%/"

    echo [3/3] Membuka website di browser: %APP_URL%
    start "" "%APP_URL%"
    echo.
    echo ==============================================================
    echo   BERHASIL! Server sudah aktif dan website telah dibuka:
    echo   URL: %APP_URL%
    echo.
    echo   Catatan: Jika koneksi MySQL terputus, Anda juga dapat
    echo   mengeklik tombol [Start] pada MySQL di XAMPP Control Panel.
    echo ==============================================================
    timeout /t 3 /nobreak >nul
    exit /b
)

echo [PERHATIAN] Folder XAMPP tidak ditemukan di C:\xampp atau D:\xampp.
pause
