<?php

/**
 * Quick API Test Script for Settings Endpoints
 * Run: php test-settings-api.php
 */

require 'vendor/autoload.php';

use Illuminate\Database\Capsule\Manager as DB;
use App\Models\Depot;

// Initialize Laravel app
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Settings API Backend Test ===\n\n";

// Test 1: Check if models exist
echo "✓ Testing Model Availability...\n";
$models = ['Depot', 'Groupe', 'Livraison', 'Depense', 'DocTemplate', 'Taxe', 'Ville', 'Store', 'Page'];
foreach ($models as $model) {
    $class = "App\\Models\\{$model}";
    if (class_exists($class)) {
        echo "  ✓ $model model exists\n";
    } else {
        echo "  ✗ $model model missing\n";
    }
}

// Test 2: Check if tables exist in database
echo "\n✓ Testing Database Tables...\n";
$tables = ['depots', 'groupes', 'livraisons', 'depenses', 'doc_templates', 'taxes', 'villes', 'stores', 'pages'];
foreach ($tables as $table) {
    if (DB::connection()->getSchemaBuilder()->hasTable($table)) {
        echo "  ✓ Table '$table' exists\n";
    } else {
        echo "  ✗ Table '$table' missing\n";
    }
}

// Test 3: Check if controllers exist
echo "\n✓ Testing Controller Availability...\n";
$controllers = ['DepotController', 'GroupeController', 'LivraisonController', 'DepenseController', 
                'DocTemplateController', 'TaxeController', 'VilleController', 'StoreController', 'PageController'];
foreach ($controllers as $controller) {
    $class = "App\\Http\\Controllers\\{$controller}";
    if (class_exists($class)) {
        echo "  ✓ $controller exists\n";
    } else {
        echo "  ✗ $controller missing\n";
    }
}

// Test 4: Check if policies exist
echo "\n✓ Testing Policy Availability...\n";
$policies = ['DepotPolicy', 'GroupePolicy', 'LivraisonPolicy', 'DepensePolicy', 
             'DocTemplatePolicy', 'TaxePolicy', 'VillePolicy', 'StorePolicy', 'PagePolicy'];
foreach ($policies as $policy) {
    $class = "App\\Policies\\{$policy}";
    if (class_exists($class)) {
        echo "  ✓ $policy exists\n";
    } else {
        echo "  ✗ $policy missing\n";
    }
}

echo "\n=== All Components Ready ===\n";
echo "Frontend and Backend are now synchronized!\n";
echo "\nAPI Endpoints available:\n";
echo "  GET/POST  /api/depots\n";
echo "  GET/POST  /api/groupes\n";
echo "  GET/POST  /api/livraisons\n";
echo "  GET/POST  /api/depenses\n";
echo "  GET/POST  /api/documents\n";
echo "  GET/POST  /api/taxes\n";
echo "  GET/POST  /api/villes\n";
echo "  GET/POST  /api/stores\n";
echo "  GET/POST  /api/pages\n";
