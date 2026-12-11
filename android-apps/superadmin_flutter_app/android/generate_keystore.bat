@echo off
title TaxKrit Android Release Keystore Generator
echo ============================================================
echo      TaxKrit Android App - Release Keystore Generator
echo ============================================================
echo.

set KEYTOOL_PATH=
if exist "C:\Program Files\Android\Android Studio\jbr\bin\keytool.exe" (
    set "KEYTOOL_PATH=C:\Program Files\Android\Android Studio\jbr\bin\keytool.exe"
) else if exist "C:\Program Files (x86)\Java\jre1.8.0_451\bin\keytool.exe" (
    set "KEYTOOL_PATH=C:\Program Files (x86)\Java\jre1.8.0_451\bin\keytool.exe"
) else if exist "C:\Program Files\Java\jdk*\bin\keytool.exe" (
    for /d %%D in ("C:\Program Files\Java\jdk*") do (
        if exist "%%D\bin\keytool.exe" set "KEYTOOL_PATH=%%D\bin\keytool.exe"
    )
)

if "%KEYTOOL_PATH%"=="" (
    echo [ERROR] keytool.exe could not be found automatically.
    echo Please ensure Android Studio or Java JDK is installed.
    pause
    exit /b 1
)

echo [OK] Using Keytool from: "%KEYTOOL_PATH%"
echo.
echo Target Keystore File : app\upload-keystore.jks
echo Key Alias            : taxkrit_release_key
echo Validity             : 10,000 Days (~27 Years)
echo.
echo ------------------------------------------------------------
echo You will now be asked to enter a password and your company details.
echo (Remember your password! You will put it in key.properties)
echo ------------------------------------------------------------
echo.

if not exist "app" mkdir app

"%KEYTOOL_PATH%" -genkey -v -keystore app/upload-keystore.jks -alias taxkrit_release_key -keyalg RSA -keysize 2048 -validity 10000

echo.
if exist "app\upload-keystore.jks" (
    echo ============================================================
    echo [SUCCESS] Keystore created successfully at:
    echo %~dp0app\upload-keystore.jks
    echo ============================================================
) else (
    echo [WARNING] Keystore was not created or was canceled.
)
echo.
pause
