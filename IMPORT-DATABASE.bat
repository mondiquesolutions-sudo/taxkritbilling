@echo off
setlocal EnableDelayedExpansion
title TaxKrit GST ERP - 1-Click Local Database Setup
color 0B

echo ============================================================================
echo   TAXKRIT GST ERP - 1-CLICK LOCAL DATABASE SETUP
echo   Tagline: SIMPLIFY TAX. EMPOWER TOMORROW.
echo ============================================================================
echo.

set "APP_DIR=%~dp0"
cd /d "%APP_DIR%"

set "MYSQL_BIN="
if exist "C:\xampp\mysql\bin\mysql.exe" set "MYSQL_BIN=C:\xampp\mysql\bin\mysql.exe"
if "%MYSQL_BIN%"=="" (
    for /d %%D in ("C:\laragon\bin\mysql\mysql*") do (
        if exist "%%~fD\bin\mysql.exe" set "MYSQL_BIN=%%~fD\bin\mysql.exe"
    )
)
if "%MYSQL_BIN%"=="" (
    where mysql >nul 2>nul
    if !errorlevel! equ 0 set "MYSQL_BIN=mysql"
)

if "%MYSQL_BIN%"=="" (
    color 0C
    echo [ERROR] MySQL binary not found in XAMPP (C:\xampp\mysql\bin\mysql.exe) or PATH.
    echo Please make sure XAMPP / MariaDB / MySQL is installed and running.
    pause
    exit /b 1
)

echo [1/3] Checking MySQL Server connection...
"%MYSQL_BIN%" -u root -e "SELECT 1;" >nul 2>nul
if !errorlevel! neq 0 (
    color 0C
    echo [ERROR] Cannot connect to local MySQL on 127.0.0.1:3306 with user 'root'.
    echo Please ensure the MySQL module is started in your XAMPP Control Panel.
    pause
    exit /b 1
)

echo [2/3] Creating database 'gst_erp_system' if not exists...
"%MYSQL_BIN%" -u root -e "CREATE DATABASE IF NOT EXISTS gst_erp_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

echo [3/3] Importing production database tables and SuperAdmin account...
if exist "%APP_DIR%database\production_database.sql" (
    "%MYSQL_BIN%" -u root gst_erp_system < "%APP_DIR%database\production_database.sql"
    echo [SUCCESS] Database imported successfully from database\production_database.sql!
) else if exist "%APP_DIR%database\schema.sql" (
    "%MYSQL_BIN%" -u root gst_erp_system < "%APP_DIR%database\schema.sql"
    echo [SUCCESS] Database imported successfully from database\schema.sql!
) else (
    echo [WARNING] No SQL file found in database folder.
)

echo.
echo ============================================================================
echo   DATABASE INITIALIZED READY FOR LOCAL HOSTING!
echo   Database Name: gst_erp_system
echo   SuperAdmin Email: taxkritbilling@gmail.com
echo   SuperAdmin Password: Adminsuper@123
echo ============================================================================
echo.
pause
