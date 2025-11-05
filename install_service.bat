@echo off
echo ========================================
echo MySQL Backup Daemon - Service Installer
echo ========================================
echo.

set NSSM_PATH=nssm.exe
set SERVICE_NAME=BackupDaemon
set PHP_PATH=C:\xampp\php\php.exe
set SCRIPT_PATH=%~dp0worker\backup_daemon.php
set APP_DIR=%~dp0
set LOG_DIR=%~dp0logs

if not exist "%LOG_DIR%" mkdir "%LOG_DIR%"

where nssm.exe >nul 2>&1
if %ERRORLEVEL% NEQ 0 (
    echo ERROR: nssm.exe not found in PATH
    echo.
    echo Please download NSSM from: https://nssm.cc/download
    echo Extract nssm.exe to this directory or add to PATH
    echo.
    pause
    exit /b 1
)

echo Checking if service already exists...
nssm status %SERVICE_NAME% >nul 2>&1
if %ERRORLEVEL% EQU 0 (
    echo Service already exists. Stopping and removing...
    nssm stop %SERVICE_NAME%
    timeout /t 2 /nobreak >nul
    nssm remove %SERVICE_NAME% confirm
    timeout /t 2 /nobreak >nul
)

echo Installing service...
nssm install %SERVICE_NAME% "%PHP_PATH%" "%SCRIPT_PATH%"

echo Configuring service...
nssm set %SERVICE_NAME% AppDirectory "%APP_DIR%"
nssm set %SERVICE_NAME% DisplayName "MySQL Backup Daemon"
nssm set %SERVICE_NAME% Description "Automatic MySQL backup scheduler daemon"
nssm set %SERVICE_NAME% Start SERVICE_AUTO_START

nssm set %SERVICE_NAME% AppStdout "%LOG_DIR%\service_stdout.log"
nssm set %SERVICE_NAME% AppStderr "%LOG_DIR%\service_stderr.log"
nssm set %SERVICE_NAME% AppRotateFiles 1
nssm set %SERVICE_NAME% AppRotateBytes 1048576

echo Starting service...
nssm start %SERVICE_NAME%

timeout /t 2 /nobreak >nul

echo.
echo Checking service status...
nssm status %SERVICE_NAME%

echo.
echo ========================================
echo Service installed successfully!
echo ========================================
echo.
echo Service Name: %SERVICE_NAME%
echo Display Name: MySQL Backup Daemon
echo Status: Check above
echo.
echo Logs location: %LOG_DIR%
echo.
echo To manage the service:
echo - Start:   nssm start %SERVICE_NAME%
echo - Stop:    nssm stop %SERVICE_NAME%
echo - Restart: nssm restart %SERVICE_NAME%
echo - Status:  nssm status %SERVICE_NAME%
echo.
pause

