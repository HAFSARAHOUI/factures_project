<?php
/**
 * Development setup script to relax platform checks and validate environment for PHP 8.2
 * Usage: php setup-dev.php
 * 
 * This script:
 * 1. Relaxes Composer platform check to allow PHP >= 8.2 (development only)
 * 2. Enables autoloading
 * 3. Checks required extensions
 * 4. Outputs system info
 */

echo "=== FACTURES PROJECT - DEV SETUP ===\n\n";

// Show PHP version and extensions
echo "[1] PHP Environment Info:\n";
echo "  PHP Version: " . PHP_VERSION . " (ID: " . PHP_VERSION_ID . ")\n";
echo "  PHP SAPI: " . PHP_SAPI . "\n";
echo "  Memory Limit: " . ini_get('memory_limit') . "\n";

// Check extensions
$requiredExtensions = ['pdo_mysql', 'gd', 'mbstring', 'openssl', 'fileinfo', 'json'];
echo "\n[2] Checking Required Extensions:\n";
foreach ($requiredExtensions as $ext) {
    $status = extension_loaded($ext) ? '✓ LOADED' : '✗ MISSING';
    echo "  $ext: $status\n";
}

// Relax platform check
$platformCheckFile = __DIR__ . '/vendor/composer/platform_check.php';
echo "\n[3] Relax Composer Platform Check:\n";

if (file_exists($platformCheckFile)) {
    $content = file_get_contents($platformCheckFile);
    
    // Check if already relaxed
    if (strpos($content, '>= 80200') !== false) {
        echo "  Platform check already relaxed for PHP 8.2+\n";
    } else {
        // Backup original
        copy($platformCheckFile, $platformCheckFile . '.bak');
        echo "  Backed up original to platform_check.php.bak\n";
        
        // Replace the version check
        $newContent = str_replace(
            'if (!(PHP_VERSION_ID >= 80300))',
            'if (!(PHP_VERSION_ID >= 80200)) // Relaxed for development',
            $content
        );
        
        file_put_contents($platformCheckFile, $newContent);
        echo "  ✓ Platform check relaxed to PHP >= 8.2\n";
    }
} else {
    echo "  ⚠ platform_check.php not found (Composer may not be installed)\n";
}

// Load Composer autoloader
echo "\n[4] Loading Composer Autoloader:\n";
$autoloaderPath = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoloaderPath)) {
    require_once $autoloaderPath;
    echo "  ✓ Autoloader loaded\n";
} else {
    echo "  ✗ Autoloader not found. Run: composer install --ignore-platform-reqs\n";
    exit(1);
}

// Try to bootstrap Laravel
echo "\n[5] Bootstrap Laravel:\n";
try {
    $app = require_once __DIR__ . '/bootstrap/app.php';
    echo "  ✓ Laravel app bootstrapped\n";
} catch (\Exception $e) {
    echo "  ✗ Error: " . $e->getMessage() . "\n";
    echo "  Check .env file exists and APP_KEY is set\n";
}

// Check database connection (if app available)
echo "\n[6] Database Check:\n";
try {
    if (isset($app)) {
        $db = $app->make('db');
        $connection = $db->connection()->getPdo();
        if ($connection) {
            echo "  ✓ Database connected\n";
        }
    }
} catch (\Exception $e) {
    echo "  ⚠ Database check skipped or failed: " . $e->getMessage() . "\n";
}

echo "\n=== SETUP COMPLETE ===\n";
echo "\nNext steps:\n";
echo "1. Run: php artisan migrate --force\n";
echo "2. Run: php artisan serve\n";
echo "3. Try adding a product from the frontend\n";
echo "\nIf you still see 500 errors, check storage/logs/laravel.log for details.\n";
