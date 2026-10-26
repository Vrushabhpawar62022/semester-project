@echo off
setlocal enabledelayedexpansion

title CampusAI - Startup Script

echo ===================================================
echo        CAMPUSAI - SMART COLLEGE ASSISTANT
echo ===================================================
echo.

:: 1. Navigate to script directory reliably
cd /d "%~dp0"
echo [INFO] Working directory: %CD%

:: 2. Check for required software
echo [INFO] Checking prerequisites...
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
            echo [ERROR] Failed to download PHP. Please check your internet connection or install manually.
            goto :error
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
echo [INFO] Using PHP at: !PHP_EXE!
for %%F in ("!PHP_EXE!") do set "PATH=%%~dpF;%PATH%"

echo [INFO] Checking required PHP extensions...
"!PHP_EXE!" -r "if(extension_loaded('pdo_mysql') === false) exit(1); if(extension_loaded('curl') === false) exit(2);"
if %ERRORLEVEL% equ 1 (
    echo [ERROR] The 'pdo_mysql' extension is missing or disabled in php.ini.
    goto :error
)
if %ERRORLEVEL% equ 2 (
    echo [ERROR] The 'curl' extension is missing or disabled in php.ini.
    goto :error
)

:: 3. Check environment configuration
if not exist ".env" (
    echo [WARNING] .env file not found.
    echo Creating a default .env file...
    echo OPENAI_API_KEY=your_api_key_here > .env
    echo DB_HOST=localhost >> .env
    echo DB_USER=root >> .env
    echo DB_PASS= >> .env
    echo DB_NAME=campusai >> .env
    echo [INFO] Created default .env. Please configure your API keys.
)

:: 3.5 Start Portable Database (if bundled)
if exist "%~dp0mysql\bin\mysqld.exe" (
    echo [INFO] Portable MariaDB detected. Starting database server on port 3307...
    start "CampusAI Database" /b "%~dp0mysql\bin\mysqld.exe" --port=3307 --datadir="%~dp0mysql\data" --console >nul 2>&1
    :: Wait a few seconds for it to start
    ping 127.0.0.1 -n 4 >nul
)

:: 4. Check Database Connection (via PHP)
echo [INFO] Testing MySQL database connection...
"!PHP_EXE!" -r "require 'includes/config.php'; try { $pdo = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT, DB_USER, DB_PASS); $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); $stmt = $pdo->query('SHOW DATABASES LIKE \''.DB_NAME.'\''); if($stmt->rowCount() == 0) { exit(2); } exit(0); } catch(Exception $e) { exit(1); }"
if %ERRORLEVEL% equ 1 (
    echo [WARNING] MySQL database connection failed.
    echo [INFO] A valid MySQL root password is required to initialize the secure application database.
    set /p MYSQL_ROOT_PASS="Enter MySQL root password (or press Enter if empty): "
    "!PHP_EXE!" setup_database.php
    if !ERRORLEVEL! neq 0 (
        echo [WARNING] Failed to set up database. The AI server will start, but login and database features will be blocked.
    )
) else if %ERRORLEVEL% equ 2 (
    echo [INFO] The 'campusai' database is missing. Initializing...
    set /p MYSQL_ROOT_PASS="Enter MySQL root password to create the database (or press Enter if empty): "
    "!PHP_EXE!" setup_database.php
    if !ERRORLEVEL! neq 0 (
        echo [WARNING] Failed to set up database. The AI server will start, but database features will fail.
    )
) else (
    echo [INFO] Database connection and schema verified successfully.
)

:: 4.5 Check Local AI
echo [INFO] Checking local AI status...
call :check_local_ai

:: 5. Check if Port 8000 is in use
echo [INFO] Checking port 8000...
netstat -ano | findstr "LISTENING" | findstr ":8000" >nul 2>nul
if %ERRORLEVEL% equ 0 (
    echo [INFO] Port 8000 is already in use. Checking if CampusAI is already running...
    curl.exe -s -f http://localhost:8000/login.php >nul 2>nul
    if !ERRORLEVEL! equ 0 (
        echo [INFO] CampusAI Server is already running in the background!
        echo Opening browser...
        start http://localhost:8000/login.php
        goto :eof
    ) else (
        echo [ERROR] Port 8000 is in use by another unrelated program.
        echo Please stop the conflicting service on port 8000.
        goto :error
    )
)

:: 6. Start the Backend Server
echo [INFO] Starting PHP Development Server on port 8000...
:: Start in a new terminal window with a specific title so stop.bat can find it
start "CampusAI Server" cmd /c "title CampusAI Server && echo Starting CampusAI PHP Server... && echo Press Ctrl+C to stop. && "!PHP_EXE!" -S localhost:8000"

:: 7. Wait briefly and check readiness
echo [INFO] Waiting for server to initialize...
ping 127.0.0.1 -n 3 > nul

curl.exe -s -f http://localhost:8000/login.php >nul 2>nul
if %ERRORLEVEL% neq 0 (
    echo [ERROR] The server started but the HTTP endpoint is not responding.
    echo Check the 'CampusAI Server' terminal window for PHP errors.
    goto :error
)

:: 8. Display success
echo.
echo ===================================================
echo        STARTUP SUCCESSFUL
echo ===================================================
echo Backend/Frontend: http://localhost:8000
echo Status: Server is responding.
echo.
echo To stop the server safely, run: stop.bat
echo.

:: Open in default browser
start http://localhost:8000/login.php

goto :eof

:error
echo.
echo [!] Startup aborted due to errors.
exit /b 1

:check_local_ai
findstr /i "AI_PROVIDER=groq" .env >nul 2>nul
if %ERRORLEVEL% equ 0 (
    echo [INFO] AI Provider: Cloud AI [Groq].
    exit /b 0
)
findstr /i "AI_PROVIDER=openai" .env >nul 2>nul
if %ERRORLEVEL% equ 0 (
    echo [INFO] AI Provider: Cloud AI [OpenAI].
    exit /b 0
)

curl.exe -s -f http://127.0.0.1:11434/api/tags >nul 2>nul
if %ERRORLEVEL% equ 0 (
    echo [INFO] Ollama is active on http://127.0.0.1:11434.
    curl.exe -s http://127.0.0.1:11434/api/tags | findstr "qwen2.5:3b" >nul 2>nul
    if %ERRORLEVEL% neq 0 (
        echo [WARNING] Model 'qwen2.5:3b' is not installed yet.
        echo [INFO] Run 'install_ollama.bat' to download the model.
    ) else (
        echo [INFO] AI model 'qwen2.5:3b' is ready.
    )
    exit /b 0
)

set "OLLAMA_EXE="
where ollama >nul 2>nul
if %ERRORLEVEL% equ 0 set "OLLAMA_EXE=ollama"
if not defined OLLAMA_EXE if exist "%LOCALAPPDATA%\Programs\Ollama\ollama.exe" set "OLLAMA_EXE=%LOCALAPPDATA%\Programs\Ollama\ollama.exe"
if not defined OLLAMA_EXE if exist "C:\Program Files\Ollama\ollama.exe" set "OLLAMA_EXE=C:\Program Files\Ollama\ollama.exe"

if defined OLLAMA_EXE (
    echo [INFO] Ollama is installed but not running. Starting background service...
    start "Ollama Background" /b "!OLLAMA_EXE!" serve >nul 2>&1
    ping 127.0.0.1 -n 4 >nul
    curl.exe -s -f http://127.0.0.1:11434/api/tags >nul 2>nul
    if !ERRORLEVEL! equ 0 (
        echo [INFO] Ollama service started successfully!
    ) else (
        echo [WARNING] Ollama started, initializing in background...
    )
    exit /b 0
)

echo.
echo ========================================================
echo [WARNING] Local AI (Ollama) is NOT installed or running!
echo The AI Assistant will show a connection error until Ollama is set up.
echo Run 'install_ollama.bat' to install Ollama with 1 click.
echo ========================================================
echo.
exit /b 0
