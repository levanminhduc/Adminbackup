@echo off
echo Stopping MySQL Backup Worker...
echo.

tasklist /FI "WINDOWTITLE eq MySQL Backup Worker*" 2>NUL | find /I /N "php.exe">NUL
if "%ERRORLEVEL%"=="0" (
    echo Found worker process, stopping...
    taskkill /FI "WINDOWTITLE eq MySQL Backup Worker*" /F
    echo Worker stopped.
) else (
    echo Worker process not found.
    echo.
    echo Attempting to kill all php.exe processes related to backup_daemon.php...
    wmic process where "commandline like '%%backup_daemon.php%%'" delete 2>NUL
    if %ERRORLEVEL% EQU 0 (
        echo Processes stopped.
    ) else (
        echo No processes found.
    )
)

echo.
echo Worker daemon is now disabled.
echo Backup will only run when dashboard is open in browser.
echo.
pause

