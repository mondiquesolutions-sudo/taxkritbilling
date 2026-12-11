@echo off
setlocal EnableDelayedExpansion
title TaxKrit GST ERP - Local Offline Server
color 0A

set "APP_DIR=%~dp0"
if not exist "%APP_DIR%artisan" (
    set "APP_DIR=%~dp0.."
)
for %%I in ("%APP_DIR%") do set "APP_DIR=%%~fI"
cd /d "%APP_DIR%"

REM Clear stale CollisionServiceProvider cache if present
if not exist "%APP_DIR%\vendor\nunomaduro\collision" (
    del /f /q "%APP_DIR%\bootstrap\cache\packages.php" 2>nul
    del /f /q "%APP_DIR%\bootstrap\cache\services.php" 2>nul
)

if not exist "%APP_DIR%\vendor\autoload.php" (
    where composer >nul 2>nul
    if !errorlevel! equ 0 (
        echo [INFO] Installing required dependencies via Composer...
        composer install --no-dev --no-security-blocking --optimize-autoloader
    )
)

set "PHP_BIN="
if exist "%APP_DIR%\runtime\php\php.exe" set "PHP_BIN=%APP_DIR%\runtime\php\php.exe"
if "%PHP_BIN%"=="" if exist "C:\xampp\php\php.exe" set "PHP_BIN=C:\xampp\php\php.exe"
if "%PHP_BIN%"=="" (
    for /d %%D in ("C:\laragon\bin\php\php*") do (
        if exist "%%~fD\php.exe" set "PHP_BIN=%%~fD\php.exe"
    )
)
if "%PHP_BIN%"=="" (
    where php >nul 2>nul
    if !errorlevel! equ 0 set "PHP_BIN=php"
)

if "%PHP_BIN%"=="" (
    color 0C
    echo [ERROR] PHP 8.2+ runtime not found!
    echo Please place portable PHP in "%APP_DIR%\runtime\php" or install XAMPP / Laragon.
    pause
    exit /b 1
)

echo ============================================================================
echo   TAXKRIT ENTERPRISE GST ERP SERVER RUNNING LOCAL
echo   Tagline: Simplify Tax. Empower Tomorrow.
echo   Business Portal : http://127.0.0.1:8000/login
echo   SuperAdmin URL  : http://127.0.0.1:8000/superadmin/login
echo   SuperAdmin User : taxkritbilling@gmail.com / Adminsuper@123
echo   Keep this window open while using TaxKrit ERP.
echo ============================================================================
echo.

start "" "http://127.0.0.1:8000/login"
"%PHP_BIN%" -S 127.0.0.1:8000 -t "%APP_DIR%\public"
