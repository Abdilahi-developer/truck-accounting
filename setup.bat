@echo off
REM Truck Accounting - one-shot local setup (Windows XAMPP/Herd)
REM Run from inside the unzipped truck-accounting folder.

echo ==^> 1/7 composer install
call composer install --no-interaction --prefer-dist || goto :error

echo ==^> 2/7 npm install
call npm install --no-audit --no-fund || goto :error

echo ==^> 3/7 build assets
call npm run build || goto :error

echo ==^> 4/7 .env + app key
if not exist .env copy .env.example .env
call php artisan key:generate --force || goto :error

echo ==^> 5/7 create database
echo Default .env uses MySQL "truck_accounting".
echo If this is your first run, open phpMyAdmin (http://localhost/phpmyadmin)
echo and run:  CREATE DATABASE truck_accounting;
echo Then set DB_USERNAME=root (DB_PASSWORD empty on XAMPP) in .env
echo.
pause

echo ==^> 6/7 migrate + seed demo data
call php artisan migrate --seed --force || goto :error

echo ==^> 7/7 storage link
call php artisan storage:link

echo.
echo DONE. Start the server with:   php artisan serve
echo Then open http://localhost:8000 - login owner@example.com / password
goto :eof

:error
echo.
echo SETUP FAILED - scroll up for the error above.
pause
