@echo off
echo Starting MySQL Backup Worker...
echo.

set PHP_PATH=C:\xampp\php\php.exe
set SCRIPT_PATH=%~dp0worker\backup_daemon.php

if not exist "%PHP_PATH%" (
    echo ERROR: PHP not found at %PHP_PATH%
    echo Please update PHP_PATH in this script
    pause
    exit /b 1
)

if not exist "%SCRIPT_PATH%" (
    echo ERROR: Worker script not found at %SCRIPT_PATH%
    pause
    exit /b 1
)

echo Starting worker in background...
start "MySQL Backup Worker" /MIN "%PHP_PATH%" "%SCRIPT_PATH%"

echo.
echo Worker started in background window.
echo Check Task Manager for php.exe process.
echo.
pause

