@echo off
setlocal enabledelayedexpansion
title CampusAI - First Run Setup

echo ===================================================
echo     CAMPUSAI - FIRST RUN SETUP WIZARD
echo ===================================================
echo.
echo This script will help you set up CampusAI on a new Windows PC.
echo.

:: 1. Check PHP
echo [1/4] Checking PHP...
set "PHP_EXE=php"
where %PHP_EXE% >nul 2>nul
if %ERRORLEVEL% neq 0 (
    set "PHP_EXE="
    if exist "%~dp0php\php.exe" set "PHP_EXE=%~dp0php\php.exe"
    if not defined PHP_EXE if exist "C:\xampp\php\php.exe" set "PHP_EXE=C:\xampp\php\php.exe"
    if not defined PHP_EXE if exist "D:\xampp\php\php.exe" set "PHP_EXE=D:\xampp\php\php.exe"
    if not defined PHP_EXE if exist "E:\xampp\php\php.exe" set "PHP_EXE=E:\xampp\php\php.exe"
    if not defined PHP_EXE if exist "C:\wamp64\bin\php\php8.2.0\php.exe" set "PHP_EXE=C:\wamp64\bin\php\php8.2.0\php.exe"
    
    if not defined PHP_EXE (
        echo [WARNING] PHP was not found on this system.
        echo [INFO] Downloading Portable PHP 8.2 automatically to make this app portable...
        if not exist "%~dp0php" mkdir "%~dp0php"
        curl.exe -sL "https://windows.php.net/downloads/releases/archives/php-8.2.10-nts-Win32-vs16-x64.zip" -o "%~dp0php\php.zip"
        if not exist "%~dp0php\php.zip" (
            echo [!] Failed to download PHP. Please check your internet connection or install manually.
            pause
            exit /b 1
        )
        echo [INFO] Extracting Portable PHP...
        powershell -Command "Expand-Archive -Path '%~dp0php\php.zip' -DestinationPath '%~dp0php' -Force"
        del "%~dp0php\php.zip"
        
        echo [INFO] Configuring PHP...
        copy "%~dp0php\php.ini-development" "%~dp0php\php.ini" >nul
        echo extension_dir = "ext" >> "%~dp0php\php.ini"
        echo extension=curl >> "%~dp0php\php.ini"
        echo extension=pdo_mysql >> "%~dp0php\php.ini"
        echo extension=mbstring >> "%~dp0php\php.ini"
        echo extension=openssl >> "%~dp0php\php.ini"
        
        set "PHP_EXE=%~dp0php\php.exe"
        echo [INFO] Portable PHP installed successfully at: !PHP_EXE!
    )
)
echo [OK] PHP is installed at: !PHP_EXE!
for %%F in ("!PHP_EXE!") do set "PATH=%%~dpF;%PATH%"

echo.
echo [1.5/4] Checking required PHP extensions...
"!PHP_EXE!" -r "if(extension_loaded('pdo_mysql') === false) exit(1); if(extension_loaded('curl') === false) exit(2);"
if %ERRORLEVEL% equ 1 (
    echo [!] The 'pdo_mysql' extension is missing or disabled in php.ini.
    pause
    exit /b 1
)
if %ERRORLEVEL% equ 2 (
    echo [!] The 'curl' extension is missing or disabled in php.ini.
    pause
    exit /b 1
)
echo [OK] PHP extensions verified.

:: 2. Check Database
echo.
echo [2/4] Checking MySQL Database...
"!PHP_EXE!" -r "require 'includes/config.php'; try { $pdo = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT, DB_USER, DB_PASS); $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); $stmt = $pdo->query('SHOW DATABASES LIKE \''.DB_NAME.'\''); if($stmt->rowCount() == 0) { exit(2); } exit(0); } catch(Exception $e) { exit(1); }"
if %ERRORLEVEL% equ 1 (
    echo [!] MySQL database connection failed.
    echo    A valid MySQL root password is required to initialize the secure application database.
    set /p MYSQL_ROOT_PASS="Enter MySQL root password (or press Enter if empty): "
    "!PHP_EXE!" setup_database.php
    if !ERRORLEVEL! neq 0 (
        echo [!] Failed to connect or set up database. Please configure MySQL access manually.
        pause
        exit /b 1
    )
) else if %ERRORLEVEL% equ 2 (
    echo [!] The 'campusai' database is missing. Initializing...
    set /p MYSQL_ROOT_PASS="Enter MySQL root password to create the database (or press Enter if empty): "
    "!PHP_EXE!" setup_database.php
    if !ERRORLEVEL! neq 0 (
        echo [!] Failed to set up database. Please configure MySQL access manually.
        pause
        exit /b 1
    )
) else (
    echo [OK] MySQL is running and database exists.
)

:: 3. Check Ollama
echo.
echo [3/4] Checking Ollama Local AI...
curl.exe -s -f http://127.0.0.1:11434/api/tags >nul 2>nul
if %ERRORLEVEL% neq 0 (
    echo [!] Ollama is not running. 
    echo    Please install Ollama from https://ollama.com and start it.
) else (
    echo [OK] Ollama is running.
    echo Checking for qwen2.5:3b model...
    curl.exe -s http://127.0.0.1:11434/api/tags | findstr "qwen2.5:3b" >nul 2>nul
    if !ERRORLEVEL! neq 0 (
        echo [!] Model 'qwen2.5:3b' is missing. 
        echo Checking disk space...
        for /f "usebackq tokens=*" %%a in (`powershell -Command "if ((Get-WmiObject Win32_LogicalDisk -Filter \"DeviceID='%SystemDrive%'\").FreeSpace -gt 3GB) { echo OK } else { echo LOW }"`) do set DISK_SPACE=%%a
        if "!DISK_SPACE!"=="LOW" (
            echo [WARNING] You have less than 3GB of free space. Downloading the model might fail.
            pause
        )
        echo    Opening a new window to download the model (approx 2GB).
        start "Downloading AI Model" cmd /c "ollama run qwen2.5:3b"
    ) else (
        echo [OK] AI Model qwen2.5:3b is installed.
    )
)

:: 4. Check Required Directories
echo.
echo [4/5] Checking Application Directories...
if not exist "uploads" (
    echo Creating 'uploads' directory...
    mkdir uploads
)
if not exist "cache" (
    echo Creating 'cache' directory...
    mkdir cache
)
echo [OK] Directories verified.

:: 5. Environment File
echo.
echo [5/5] Setting up Configuration...
if not exist ".env" (
    echo Creating .env file from template...
    copy .env.example .env >nul
    echo [OK] Configuration created.
) else (
    echo [OK] Configuration (.env) already exists.
)

echo.
echo ===================================================
echo SETUP COMPLETE!
echo ===================================================
echo Please read DATABASE_MIGRATION.md to import your database.
echo When ready, run "Start Campus AI.bat" to launch the app!
echo.
pause
