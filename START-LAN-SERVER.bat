@echo off
setlocal EnableDelayedExpansion
title TaxKrit GST ERP - LAN Multi-Computer Server (0.0.0.0:8000)
color 0B

set "APP_DIR=%~dp0"
cd /d "%APP_DIR%"

set "PHP_BIN="
if exist "%APP_DIR%runtime\php\php.exe" set "PHP_BIN=%APP_DIR%runtime\php\php.exe"
if "%PHP_BIN%"=="" if exist "C:\xampp\php\php.exe" set "PHP_BIN=C:\xampp\php\php.exe"
if "%PHP_BIN%"=="" (
    where php >nul 2>nul
    if !errorlevel! equ 0 set "PHP_BIN=php"
)

if "%PHP_BIN%"=="" (
    echo [ERROR] PHP binary not found in XAMPP or PATH.
    pause
    exit /b 1
)

for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"IPv4 Address"') do (
    set "MY_IP=%%a"
    goto :ip_found
)
:ip_found
if not "%MY_IP%"=="" set "MY_IP=%MY_IP: =%"

echo ============================================================================
echo   TAXKRIT GST ERP - LOCAL AREA NETWORK (LAN) SERVER
echo   Local Access URL : http://127.0.0.1:8000/login
if not "%MY_IP%"=="" (
echo   Office LAN URL   : http://%MY_IP%:8000/login
)
echo   SuperAdmin URL   : http://127.0.0.1:8000/superadmin/login
echo   SuperAdmin Email : taxkritbilling@gmail.com
echo   Master Password  : Adminsuper@123
echo   (Other PCs on your WiFi / LAN can access TaxKrit using the Office LAN URL)
echo ============================================================================
echo.

start "" "http://127.0.0.1:8000/login"
"%PHP_BIN%" -S 0.0.0.0:8000 -t "%APP_DIR%public"
