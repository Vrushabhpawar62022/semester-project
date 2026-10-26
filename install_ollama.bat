@echo off
setlocal enabledelayedexpansion

title CampusAI - Local AI (Ollama) Setup

echo ===================================================
echo        CAMPUSAI - LOCAL AI (OLLAMA) SETUP
echo ===================================================
echo.
echo This script will set up the local AI engine (Ollama)
echo and download the 'qwen2.5:3b' model so that the
echo CampusAI Assistant and Chatbot work offline smoothly.
echo.

:: 1. Detect if Ollama is already installed
echo [INFO] Checking if Ollama is installed...
set "OLLAMA_EXE="
where ollama >nul 2>nul
if %ERRORLEVEL% equ 0 set "OLLAMA_EXE=ollama"
if not defined OLLAMA_EXE if exist "%LOCALAPPDATA%\Programs\Ollama\ollama.exe" set "OLLAMA_EXE=%LOCALAPPDATA%\Programs\Ollama\ollama.exe"
if not defined OLLAMA_EXE if exist "C:\Program Files\Ollama\ollama.exe" set "OLLAMA_EXE=C:\Program Files\Ollama\ollama.exe"

if defined OLLAMA_EXE (
    echo [INFO] Ollama is already installed at: !OLLAMA_EXE!
    goto :start_service
)

:: 2. Download and install Ollama
echo.
echo [WARNING] Ollama is NOT installed on this machine.
echo [INFO] Downloading Ollama installer from https://ollama.com ...
echo (Please wait, downloading OllamaSetup.exe...)
echo.

set "INSTALLER_PATH=%TEMP%\OllamaSetup.exe"
if exist "%INSTALLER_PATH%" del /f /q "%INSTALLER_PATH%" >nul 2>nul

curl.exe -L --progress-bar "https://ollama.com/download/OllamaSetup.exe" -o "%INSTALLER_PATH%"
if not exist "%INSTALLER_PATH%" (
    echo [ERROR] Download failed. Please download and install Ollama manually from:
    echo        https://ollama.com/download
    goto :error
)

echo.
echo [INFO] Download completed. Starting Ollama installer...
echo [INFO] Please complete the installation wizard on your screen.
echo.
start /wait "" "%INSTALLER_PATH%"

:: 3. Re-check for Ollama executable
set "OLLAMA_EXE="
where ollama >nul 2>nul
if %ERRORLEVEL% equ 0 set "OLLAMA_EXE=ollama"
if not defined OLLAMA_EXE if exist "%LOCALAPPDATA%\Programs\Ollama\ollama.exe" set "OLLAMA_EXE=%LOCALAPPDATA%\Programs\Ollama\ollama.exe"
if not defined OLLAMA_EXE if exist "C:\Program Files\Ollama\ollama.exe" set "OLLAMA_EXE=C:\Program Files\Ollama\ollama.exe"

if not defined OLLAMA_EXE (
    echo [ERROR] Ollama installation was not detected.
    echo Please install Ollama manually from https://ollama.com and restart this script.
    goto :error
)

echo [INFO] Ollama installed successfully at: !OLLAMA_EXE!

:start_service
:: Add Ollama folder to PATH for current session
for %%F in ("!OLLAMA_EXE!") do set "PATH=%%~dpF;%PATH%"

:: 4. Check if Ollama service is running on 11434
echo.
echo [INFO] Checking if Ollama service is responding on http://127.0.0.1:11434 ...
curl.exe -s -f http://127.0.0.1:11434/api/tags >nul 2>nul
if %ERRORLEVEL% neq 0 (
    echo [INFO] Ollama background service is not running. Starting it now...
    start "Ollama Background Service" /b "!OLLAMA_EXE!" serve >nul 2>&1
    ping 127.0.0.1 -n 5 >nul
    curl.exe -s -f http://127.0.0.1:11434/api/tags >nul 2>nul
    if !ERRORLEVEL! neq 0 (
        echo [INFO] Launching Ollama app...
        if exist "%LOCALAPPDATA%\Programs\Ollama\ollama app.exe" (
            start "" "%LOCALAPPDATA%\Programs\Ollama\ollama app.exe"
            ping 127.0.0.1 -n 6 >nul
        )
    )
)

curl.exe -s -f http://127.0.0.1:11434/api/tags >nul 2>nul
if %ERRORLEVEL% neq 0 (
    echo [WARNING] Ollama server did not respond yet.
    echo Please ensure Ollama is open from the Start menu or System Tray.
) else (
    echo [INFO] Ollama service is active and responding!
)

:: 5. Check and pull the required model: qwen2.5:3b
echo.
echo [INFO] Checking for AI model 'qwen2.5:3b'...
curl.exe -s http://127.0.0.1:11434/api/tags | findstr "qwen2.5:3b" >nul 2>nul
if %ERRORLEVEL% equ 0 (
    echo [INFO] Model 'qwen2.5:3b' is already installed and ready!
) else (
    echo [INFO] Model 'qwen2.5:3b' needs to be downloaded (~2.0 GB).
    echo [INFO] Pulling model from Ollama library now. Please keep your internet connected...
    echo.
    "!OLLAMA_EXE!" pull qwen2.5:3b
    if !ERRORLEVEL! neq 0 (
        echo.
        echo [WARNING] Failed to pull qwen2.5:3b. Retrying...
        "!OLLAMA_EXE!" run qwen2.5:3b "Hello" >nul 2>nul
    )
)

:: 6. Final verification test
echo.
echo [INFO] Running quick test with CampusAI backend...
curl.exe -s http://127.0.0.1:11434/api/tags | findstr "qwen2.5:3b" >nul 2>nul
if %ERRORLEVEL% equ 0 (
    echo.
    echo ===================================================
    echo        OLLAMA AI SETUP SUCCESSFUL!
    echo ===================================================
    echo Local AI (Ollama) is now running on http://127.0.0.1:11434
    echo Model 'qwen2.5:3b' is loaded and ready.
    echo You can now use the CampusAI Assistant without any errors!
    echo ===================================================
) else (
    echo.
    echo [NOTE] Ollama is installed. If model download did not finish,
    echo run 'ollama run qwen2.5:3b' in cmd to complete it.
)

echo.
pause
goto :eof

:error
echo.
echo [!] Setup failed. Please follow the instructions above or refer to TROUBLESHOOTING.md.
echo.
pause
exit /b 1
