@echo off
setlocal EnableDelayedExpansion
title TaxKrit GST ERP - Offline Windows Installer
color 0A

echo ============================================================================
echo   TAXKRIT ENTERPRISE GST, INVOICE, ACCOUNTING ^& MULTI-GSTIN ERP
echo   OFFLINE WINDOWS INSTALLATION WIZARD (v2.0)
echo   Tagline: SIMPLIFY TAX. EMPOWER TOMORROW.
echo ============================================================================
echo.

set "SOURCE_DIR=%~dp0"
if not exist "%SOURCE_DIR%artisan" (
    set "SOURCE_DIR=%~dp0.."
)
for %%I in ("%SOURCE_DIR%") do set "SOURCE_DIR=%%~fI"

set "INSTALL_DIR=C:\TaxKrit-GST-ERP"
echo Default Installation Directory: %INSTALL_DIR%
set /p "USER_DIR=Press ENTER to install to [%INSTALL_DIR%] or type custom path: "
if not "%USER_DIR%"=="" set "INSTALL_DIR=%USER_DIR%"

echo.
echo [1/6] Creating installation directory at "%INSTALL_DIR%"...
if not exist "%INSTALL_DIR%" mkdir "%INSTALL_DIR%"

echo [2/6] Copying TaxKrit GST ERP application files...
xcopy "%SOURCE_DIR%\*" "%INSTALL_DIR%\" /E /I /H /Y /Q >nul

echo [3/6] Creating required offline storage and cache folders...
if not exist "%INSTALL_DIR%\bootstrap\cache" mkdir "%INSTALL_DIR%\bootstrap\cache"
if not exist "%INSTALL_DIR%\storage\app\public\businesses\logos" mkdir "%INSTALL_DIR%\storage\app\public\businesses\logos"
if not exist "%INSTALL_DIR%\storage\app\public\businesses\signatures" mkdir "%INSTALL_DIR%\storage\app\public\businesses\signatures"
if not exist "%INSTALL_DIR%\storage\framework\cache\data" mkdir "%INSTALL_DIR%\storage\framework\cache\data"
if not exist "%INSTALL_DIR%\storage\framework\sessions" mkdir "%INSTALL_DIR%\storage\framework\sessions"
if not exist "%INSTALL_DIR%\storage\framework\views" mkdir "%INSTALL_DIR%\storage\framework\views"
if not exist "%INSTALL_DIR%\storage\logs" mkdir "%INSTALL_DIR%\storage\logs"

REM Remove any stale package discovery cache
del /f /q "%INSTALL_DIR%\bootstrap\cache\packages.php" 2>nul
del /f /q "%INSTALL_DIR%\bootstrap\cache\services.php" 2>nul

echo [4/6] Configuring environment (.env)...
if not exist "%INSTALL_DIR%\.env" (
    copy /Y "%INSTALL_DIR%\.env.example" "%INSTALL_DIR%\.env" >nul
)

REM Detect PHP binary from bundled runtime, XAMPP, Laragon, WAMP, or PATH
set "PHP_BIN="
if exist "%INSTALL_DIR%\runtime\php\php.exe" set "PHP_BIN=%INSTALL_DIR%\runtime\php\php.exe"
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

echo [5/6] Checking PHP runtime and database initialization...
if not "%PHP_BIN%"=="" (
    echo       Found PHP: %PHP_BIN%
    pushd "%INSTALL_DIR%"
    if not exist "%INSTALL_DIR%\vendor\autoload.php" (
        where composer >nul 2>nul
        if !errorlevel! equ 0 (
            echo       Running composer install to populate vendor dependencies...
            composer install --no-dev --no-security-blocking --optimize-autoloader
        )
    )
    if exist "%INSTALL_DIR%\vendor\autoload.php" (
        "%PHP_BIN%" artisan key:generate --force >nul 2>nul
        "%PHP_BIN%" artisan package:discover --ansi >nul 2>nul
        "%PHP_BIN%" artisan storage:link >nul 2>nul
    ) else (
        echo       NOTE: vendor\ folder not yet installed. Run composer install once or copy offline vendor bundle.
    )
    popd
) else (
    echo       WARNING: PHP 8.2+ was not detected in PATH, C:\xampp\php, or C:\laragon\bin\php.
    echo       Please install XAMPP / Laragon or place portable PHP 8.2 in "%INSTALL_DIR%\runtime\php".
)

echo [6/6] Creating Desktop Shortcuts...
powershell -NoProfile -ExecutionPolicy Bypass -Command ^
    "$ws = New-Object -ComObject WScript.Shell; ^
     $dt = [Environment]::GetFolderPath('Desktop'); ^
     $s1 = $ws.CreateShortcut((Join-Path $dt 'TaxKrit GST ERP.lnk')); ^
     if (Test-Path '%INSTALL_DIR%\TaxKrit-ERP-Launcher.exe') { $s1.TargetPath = '%INSTALL_DIR%\TaxKrit-ERP-Launcher.exe'; } else { $s1.TargetPath = '%INSTALL_DIR%\START-TAXKRIT-ERP.bat'; } ^
     $s1.WorkingDirectory = '%INSTALL_DIR%'; ^
     $s1.Description = 'Launch TaxKrit Enterprise GST ERP'; ^
     $s1.Save();"

echo.
echo ============================================================================
echo   INSTALLATION COMPLETED SUCCESSFULLY!
echo   Installed Path : %INSTALL_DIR%
echo   Desktop Icon   : TaxKrit GST ERP
echo   SuperAdmin URL : http://127.0.0.1:8000/superadmin/login
echo   SuperAdmin User: taxkritbilling@gmail.com / Adminsuper@123
echo   Business Login : http://127.0.0.1:8000/login (Register your business via SuperAdmin)
echo ============================================================================
echo.
pause
