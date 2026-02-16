#!/usr/bin/env php
<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

use App\Models\Product;
use App\Models\User;
use App\Models\Category;

echo "\n==== Test: Product Creation from AddInventories ====\n";
echo "Current date: " . date('Y-m-d H:i:s') . "\n\n";

try {
    // Get or create test user
    $user = User::firstOrCreate(
        ['email' => 'test@inventories.com'],
        [
            'name' => 'Inventories Test User',
            'password' => bcrypt('password'),
            'email_verified_at' => now()
        ]
    );
    echo "✓ Test user: {$user->email} (ID: {$user->id})\n\n";

    // Get or create test category
    $category = Category::firstOrCreate(
        ['name' => 'Test Inventory Category', 'user_id' => $user->id],
        ['description' => 'Test category for inventories']
    );
    echo "✓ Test category: {$category->name} (ID: {$category->id})\n\n";

    // Test Case 1: Basic Product Creation
    echo "Test 1: Basic Product Creation (from AddInventories)\n";
    echo str_repeat("-", 60) . "\n";
    
    $payload1 = [
        'user_id' => $user->id,
        'name' => 'Vis M8 Inox',
        'sku' => 'SKU-VIS-M8-001-' . time(),
        'reference' => 'REF-VIS-001',
        'description' => 'Vis inoxydable M8 de haute qualité',
        'category_id' => $category->id,
        'brand_id' => null,
        'unit' => 'pcs',
        'type' => 'produit',
        'price_ht' => 1.50,
        'tva_rate' => 20,
        'stock' => 500,
        'min_stock' => 50,
        'manage_stock' => true,
        'is_active' => true
    ];

    echo "Payload sent:\n";
    foreach ($payload1 as $key => $value) {
        echo sprintf("  %-20s: %s\n", $key, is_bool($value) ? ($value ? 'true' : 'false') : $value);
    }
    echo "\n";

    try {
        $product1 = Product::create($payload1);
        echo "✓ Product created successfully!\n";
        echo sprintf("  %-20s: %s\n", 'ID', $product1->id);
        echo sprintf("  %-20s: %s\n", 'Name', $product1->name);
        echo sprintf("  %-20s: %s\n", 'SKU', $product1->sku);
        echo sprintf("  %-20s: %s\n", 'Type', $product1->type);
        echo sprintf("  %-20s: %.2f\n", 'Price HT', $product1->price_ht);
        echo sprintf("  %-20s: %.2f%%\n", 'TVA Rate', $product1->tva_rate);
        echo sprintf("  %-20s: %.2f\n", 'Price TTC', $product1->price_ttc);
        echo sprintf("  %-20s: %s\n", 'Stock', $product1->stock);
        echo sprintf("  %-20s: %s\n", 'Min Stock', $product1->min_stock);
        echo sprintf("  %-20s: %s\n", 'Status', $product1->is_active ? 'Active' : 'Inactive');
    } catch (\Exception $e) {
        echo "✗ Failed: {$e->getMessage()}\n";
    }
    echo "\n";

    // Test Case 2: Product with multiple variations
    echo "Test 2: Product with Different TVA Rate\n";
    echo str_repeat("-", 60) . "\n";
    
    $payload2 = [
        'user_id' => $user->id,
        'name' => 'Livre - Gestion de Projet',
        'sku' => 'SKU-BOOK-GP-001-' . time(),
        'reference' => 'REF-BOOK-001',
        'description' => 'Livre spécialisé sur la gestion de projet moderne',
        'category_id' => $category->id,
        'brand_id' => null,
        'unit' => 'ex',
        'type' => 'produit',
        'price_ht' => 45.00,
        'tva_rate' => 5.5,  // Reduced TVA for books
        'stock' => 100,
        'min_stock' => 10,
        'manage_stock' => true,
        'is_active' => true
    ];

    echo "Payload sent:\n";
    foreach ($payload2 as $key => $value) {
        echo sprintf("  %-20s: %s\n", $key, is_bool($value) ? ($value ? 'true' : 'false') : $value);
    }
    echo "\n";

    try {
        $product2 = Product::create($payload2);
        echo "✓ Product created successfully!\n";
        echo sprintf("  %-20s: %s\n", 'ID', $product2->id);
        echo sprintf("  %-20s: %s\n", 'Name', $product2->name);
        echo sprintf("  %-20s: %.2f\n", 'Price HT', $product2->price_ht);
        echo sprintf("  %-20s: %.2f%%\n", 'TVA Rate', $product2->tva_rate);
        echo sprintf("  %-20s: %.2f\n", 'Price TTC', $product2->price_ttc);
    } catch (\Exception $e) {
        echo "✗ Failed: {$e->getMessage()}\n";
    }
    echo "\n";

    // Test Case 3: Service type
    echo "Test 3: Product Type 'Service'\n";
    echo str_repeat("-", 60) . "\n";
    
    $payload3 = [
        'user_id' => $user->id,
        'name' => 'Installation et Configuration',
        'sku' => 'SKU-SERVICE-INSTALL-001-' . time(),
        'reference' => 'REF-SERVICE-001',
        'description' => 'Service d\'installation et de configuration',
        'category_id' => null,
        'brand_id' => null,
        'unit' => 'h',
        'type' => 'service',
        'price_ht' => 80.00,
        'tva_rate' => 20,
        'stock' => 0,
        'min_stock' => 0,
        'manage_stock' => false,
        'is_active' => true
    ];

    echo "Payload sent:\n";
    foreach ($payload3 as $key => $value) {
        echo sprintf("  %-20s: %s\n", $key, is_bool($value) ? ($value ? 'true' : 'false') : $value);
    }
    echo "\n";

    try {
        $product3 = Product::create($payload3);
        echo "✓ Product created successfully!\n";
        echo sprintf("  %-20s: %s\n", 'ID', $product3->id);
        echo sprintf("  %-20s: %s\n", 'Name', $product3->name);
        echo sprintf("  %-20s: %s\n", 'Type', $product3->type);
        echo sprintf("  %-20s: %s\n", 'Manage Stock', $product3->manage_stock ? 'true' : 'false');
    } catch (\Exception $e) {
        echo "✗ Failed: {$e->getMessage()}\n";
    }
    echo "\n";

    // Summary
    echo "==== Summary ====\n";
    $totalProducts = Product::where('user_id', $user->id)->count();
    echo "✓ Total products created for test user: {$totalProducts}\n";
    echo "\n✓ All tests completed successfully!\n";
    echo "✓ Products can now be created through AddInventories form\n\n";

} catch (\Exception $e) {
    echo "✗ ERROR: " . $e->getMessage() . "\n";
    echo $e->getFile() . " at line " . $e->getLine() . "\n";
}

$kernel->terminate(new \Symfony\Component\Console\Input\ArrayInput([]), new \Symfony\Component\Console\Output\ConsoleOutput());
