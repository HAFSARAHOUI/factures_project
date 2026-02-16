@echo off
REM =============================================
REM FACTURES PROJECT - Setup Script for PHP 8.2
REM =============================================
REM This script:
REM 1. Checks PHP extensions
REM 2. Installs composer dependencies with relaxed platform checks
REM 3. Relaxes vendor platform check to allow PHP 8.2
REM 4. Runs migrations
REM =============================================

setlocal enabledelayedexpansion

echo.
echo ========================================
echo  FACTURES PROJECT - DEV SETUP (PHP 8.2)
echo ========================================
echo.

REM Change to backend directory
cd /d "%~dp0"

REM Step 1: Check PHP version and extensions
echo [1] Checking PHP Version and Extensions...
php -v
echo.

REM Check for critical extensions
echo Checking required extensions:
php -m | findstr /i "pdo_mysql" >nul && (echo   [OK] pdo_mysql) || (echo   [MISSING] pdo_mysql - Enable in C:\xampp\php\php.ini)
php -m | findstr /i "gd" >nul && (echo   [OK] gd) || (echo   [MISSING] gd - Enable in C:\xampp\php\php.ini)
php -m | findstr /i "mbstring" >nul && (echo   [OK] mbstring) || (echo   [WARNING] mbstring not found)
php -m | findstr /i "openssl" >nul && (echo   [OK] openssl) || (echo   [WARNING] openssl not found)
echo.

REM Step 2: Check if vendor exists and install dependencies
echo [2] Installing Composer Dependencies...
if not exist "vendor\composer\platform_check.php" (
    echo Composer vendor directory not found. Running: composer install --ignore-platform-reqs
    call composer install --ignore-platform-reqs
) else (
    echo Composer dependencies already installed
)
echo.

REM Step 3: Run setup-dev.php to relax platform checks
echo [3] Running Development Setup...
if exist "setup-dev.php" (
    php setup-dev.php
) else (
    echo setup-dev.php not found, skipping
)
echo.

REM Step 4: Generate app key if needed
echo [4] Checking Laravel Configuration...
if not exist ".env" (
    echo .env file not found. Creating from .env.example...
    if exist ".env.example" (
        copy ".env.example" ".env"
    ) else (
        echo .env.example not found! Please create .env file manually
    )
)

echo Generating application key...
php artisan key:generate
echo.

REM Step 5: Run migrations
echo [5] Running Migrations...
php artisan migrate --force
echo.

REM Step 6: Create storage link
echo [6] Creating Storage Link...
php artisan storage:link
echo.

REM Step 7: Clear cache
echo [7] Clearing Application Cache...
php artisan config:clear
php artisan cache:clear
php artisan view:clear
echo.

REM Step 8: Show next steps
echo.
echo ========================================
echo  SETUP COMPLETE!
echo ========================================
echo.
echo Next steps:
echo 1. Run: php artisan serve
echo 2. Open http://127.0.0.1:8000 in your browser
echo 3. Try adding a product
echo.
echo If you see 500 errors:
echo   - Check storage/logs/laravel.log for details
echo   - Run: php artisan tinker
echo   - Try: Product::first();
echo.
echo If missing extensions, enable in C:\xampp\php\php.ini:
echo   - extension=pdo_mysql
echo   - extension=gd
echo   - extension=mbstring
echo   - extension=openssl
echo Then restart Apache in XAMPP
echo.

pause
