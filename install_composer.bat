@echo off
echo Installing Composer...
C:\xampp\php\php.exe -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
C:\xampp\php\php.exe composer-setup.php
C:\xampp\php\php.exe -r "unlink('composer-setup.php');"
echo.
echo Installing dependencies...
C:\xampp\php\php.exe composer.phar install
echo.
echo Initializing database...
C:\xampp\php\php.exe config/init_db.php
echo.
echo Done!
pause

