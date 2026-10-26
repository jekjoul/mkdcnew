@echo off
title MKDC Fingerprint Bridge - Compiler
echo ========================================================
echo  Mengompilasi MKDC Fingerprint Bridge Desktop App...
echo ========================================================
echo.

set "CSC_EXE="
if exist "C:\Windows\Microsoft.NET\Framework64\v4.0.30319\csc.exe" set "CSC_EXE=C:\Windows\Microsoft.NET\Framework64\v4.0.30319\csc.exe"
if "%CSC_EXE%"=="" if exist "C:\Windows\Microsoft.NET\Framework\v4.0.30319\csc.exe" set "CSC_EXE=C:\Windows\Microsoft.NET\Framework\v4.0.30319\csc.exe"

if "%CSC_EXE%"=="" (
    for /f "delims=" %%C in ('where csc.exe 2^>nul') do (
        set "CSC_EXE=%%C"
        goto :done_find_csc
    )
)
:done_find_csc

if "%CSC_EXE%"=="" (
    echo [ERROR] C# Compiler (csc.exe) tidak ditemukan!
    echo         Pastikan .NET Framework v4.0 terpasang di Windows.
    pause
    exit /b 1
)

echo [OK] Compiler: %CSC_EXE%
echo [1/1] Mengompilasi FingerprintBridgeApp.cs -> MKDC_Fingerprint_Bridge.exe...

"%CSC_EXE%" /target:winexe /win32icon:"%~dp0app.ico" /out:"%~dp0MKDC_Fingerprint_Bridge.exe" /r:System.dll,System.Drawing.dll,System.Windows.Forms.dll,System.Web.Extensions.dll,System.Data.dll,System.Xml.dll "%~dp0FingerprintBridgeApp.cs"

if %errorlevel% equ 0 (
    echo.
    echo ========================================================
    echo  [BERHASIL] Aplikasi MKDC Fingerprint Bridge selesai dibuat!
    echo   File executable: MKDC_Fingerprint_Bridge.exe
    echo ========================================================
) else (
    echo.
    echo [ERROR] Kompilasi gagal! Periksa pesan kesalahan di atas.
    pause
)
