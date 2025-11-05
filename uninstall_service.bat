@echo off
echo ========================================
echo MySQL Backup Daemon - Service Uninstaller
echo ========================================
echo.

set SERVICE_NAME=BackupDaemon

where nssm.exe >nul 2>&1
if %ERRORLEVEL% NEQ 0 (
    echo ERROR: nssm.exe not found in PATH
    echo.
    pause
    exit /b 1
)

echo Checking service status...
nssm status %SERVICE_NAME% >nul 2>&1
if %ERRORLEVEL% NEQ 0 (
    echo Service does not exist.
    echo.
    pause
    exit /b 0
)

echo Stopping service...
nssm stop %SERVICE_NAME%

timeout /t 3 /nobreak >nul

echo Removing service...
nssm remove %SERVICE_NAME% confirm

echo.
echo ========================================
echo Service uninstalled successfully!
echo ========================================
echo.
pause

