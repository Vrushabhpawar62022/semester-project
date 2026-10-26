@echo off
setlocal enabledelayedexpansion

title CampusAI - Stop Script

echo ===================================================
echo        CAMPUSAI - STOP SERVICES
echo ===================================================
echo.

:: We track the process running on port 8000
echo [INFO] Searching for CampusAI Server process on port 8000...

set "pid="
for /f "tokens=5" %%a in ('netstat -aon ^| findstr "LISTENING" ^| findstr ":8000"') do (
    set "pid=%%a"
)

if defined pid (
    echo [INFO] Found CampusAI Server running with PID !pid!. Stopping it...
    taskkill /F /PID !pid! >nul 2>nul
    echo [INFO] CampusAI Server stopped successfully.
) else (
    echo [INFO] No running CampusAI Server found on port 8000.
)

echo [INFO] Searching for portable MariaDB process on port 3307...
set "db_pid="
for /f "tokens=5" %%a in ('netstat -aon ^| findstr "LISTENING" ^| findstr ":3307"') do (
    set "db_pid=%%a"
)

if defined db_pid (
    echo [INFO] Found MariaDB running with PID !db_pid!. Stopping it safely...
    taskkill /F /PID !db_pid! >nul 2>nul
    echo [INFO] MariaDB stopped successfully.
) else (
    echo [INFO] No running MariaDB found on port 3307.
)

echo.
echo ===================================================
echo        ALL SERVICES STOPPED
echo ===================================================
