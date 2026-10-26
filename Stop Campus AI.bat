@echo off
setlocal enabledelayedexpansion

title CampusAI - Stop Script

echo ===================================================
echo        STOPPING CAMPUSAI SERVER
echo ===================================================
echo.

:: 1. Navigate to script directory
cd /d "%~dp0"

:: 2. Find and kill the PHP development server window using its exact window title
echo [INFO] Attempting to close the CampusAI PHP Server window...
taskkill /FI "WINDOWTITLE eq CampusAI Server*" /T /F >nul 2>nul

if %ERRORLEVEL% equ 0 (
    echo [INFO] Successfully stopped the server.
) else (
    echo [INFO] The server does not appear to be running (no window found).
)

echo.
pause
