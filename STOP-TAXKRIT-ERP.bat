@echo off
title Stop TaxKrit GST ERP Server
echo Stopping local TaxKrit GST ERP server on port 8000...
for /f "tokens=5" %%a in ('netstat -aon ^| findstr ":8000" ^| findstr "LISTENING"') do (
    taskkill /F /PID %%a >nul 2>nul
)
echo TaxKrit GST ERP Server stopped.
timeout /t 2 >nul
