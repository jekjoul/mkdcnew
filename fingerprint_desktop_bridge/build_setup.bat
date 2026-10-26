@echo off
title MKDC Fingerprint Bridge - Setup Compiler
echo ========================================================
echo  Membangun Installer MKDC Fingerprint Bridge Setup...
echo ========================================================
echo.

if exist "C:\xampp\php\php.exe" (
    "C:\xampp\php\php.exe" "%~dp0generate_sfx_installer.php"
) else (
    echo [ERROR] PHP CLI (C:\xampp\php\php.exe) tidak ditemukan!
    pause
    exit /b 1
)

echo.
echo Selesai.
pause
