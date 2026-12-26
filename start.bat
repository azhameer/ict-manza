@echo off
setlocal EnableDelayedExpansion
title ICT MANZA — Local Development Server
chcp 65001 >nul

cd /d "%~dp0"

echo.
echo ========================================================
echo            ICT MANZA - Local Web Server
echo    MAN 1 Banyumas ^| Landing Page, App ^& Admin CMS
echo ========================================================
echo.

set "PHP_EXE="

:: 1. Cek PHP di PATH
for /f "delims=" %%i in ('where php 2^>nul') do (
    if not defined PHP_EXE set "PHP_EXE=%%i"
)

:: 2. Cek lokasi umum XAMPP
if not defined PHP_EXE if exist "C:\xampp\php\php.exe" set "PHP_EXE=C:\xampp\php\php.exe"
if not defined PHP_EXE if exist "D:\xampp\php\php.exe" set "PHP_EXE=D:\xampp\php\php.exe"
if not defined PHP_EXE if exist "E:\xampp\php\php.exe" set "PHP_EXE=E:\xampp\php\php.exe"

:: 3. Cek lokasi umum Laragon
if not defined PHP_EXE if exist "C:\laragon\bin\php" (
    for /d %%d in ("C:\laragon\bin\php\php-*") do (
        if exist "%%d\php.exe" set "PHP_EXE=%%d\php.exe"
    )
)
if not defined PHP_EXE if exist "D:\laragon\bin\php" (
    for /d %%d in ("D:\laragon\bin\php\php-*") do (
        if exist "%%d\php.exe" set "PHP_EXE=%%d\php.exe"
    )
)

:: 4. Cek lokasi umum WAMP / Standalone PHP
if not defined PHP_EXE if exist "C:\wamp64\bin\php" (
    for /d %%d in ("C:\wamp64\bin\php\php*") do (
        if exist "%%d\php.exe" set "PHP_EXE=%%d\php.exe"
    )
)
if not defined PHP_EXE if exist "C:\php\php.exe" set "PHP_EXE=C:\php\php.exe"

:: Jika PHP tidak ditemukan
if not defined PHP_EXE (
    echo [ERROR] PHP tidak ditemukan di komputer ini.
    echo.
    echo Silakan instal salah satu terlebih dahulu:
    echo   - XAMPP   : https://www.apachefriends.org
    echo   - Laragon : https://laragon.org
    echo.
    echo Atau tambahkan folder php.exe ke Environment Variable PATH.
    echo.
    pause
    exit /b 1
)

set "PORT=8080"
set "HOST=localhost"
set "URL=http://%HOST%:%PORT%"

echo [OK] PHP ditemukan : %PHP_EXE%
echo [OK] Folder proyek : %CD%
echo [OK] Alamat web    : %URL%
echo.
echo Catatan Database:
echo   - Untuk penyimpanan permanen, jalankan MySQL (XAMPP/Laragon)
echo     lalu impor file: database\database.sql
echo   - Tanpa MySQL, platform tetap bisa dipratinjau menggunakan data awal.
echo.
echo Akun Default:
echo   - Admin : admin@ictmanza.sch.id  ^|  AdminManza2026!
echo   - Siswa : siswa@ictmanza.sch.id  ^|  SiswaManza2026!
echo.
echo Tautan Cepat:
echo   - Landing Page : %URL%/index.php
echo   - Login        : %URL%/login.php
echo   - App Anggota  : %URL%/app/index.php
echo   - Panel Admin  : %URL%/admin.php
echo.
echo Tekan Ctrl+C di jendela ini untuk menghentikan server.
echo ========================================================
echo.

:: Buka browser otomatis
start "" "%URL%/index.php"

:: Jalankan PHP built-in server
"%PHP_EXE%" -S %HOST%:%PORT% -t "%CD%"

echo.
echo Server dihentikan.
pause
