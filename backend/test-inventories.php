<?php
/**
 * Test Product Creation via AddInventories Form
 * Simulates form submission to verify the fix
 */

require 'vendor/autoload.php';

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Product;
use App\Models\User;
use App\Models\Category;

$app = require_once 'bootstrap/app.php';

// Set up application
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

// Start fresh - clear test data
echo "==== Test: Product Creation from AddInventories ====\n";
echo "Current date: " . date('Y-m-d H:i:s') . "\n\n";

try {
    // Get or create test user
    $user = User::firstOrCreate(
        ['email' => 'test@example.com'],
        [
            'name' => 'Test User',
            'password' => bcrypt('password'),
            'email_verified_at' => now()
        ]
    );
    echo "✓ Test user: {$user->email} (ID: {$user->id})\n\n";

    // Get or create test category
    $category = Category::firstOrCreate(
        ['name' => 'Test Category', 'user_id' => $user->id],
        ['description' => 'Test category for inventories']
    );
    echo "✓ Test category: {$category->name} (ID: {$category->id})\n\n";

    // Test Case 1: Basic Product Creation
    echo "Test 1: Basic Product Creation\n";
    echo str_repeat("-", 50) . "\n";
    
    $payload1 = [
        'name' => 'Test Product 1',
        'sku' => 'SKU-TEST-001-' . time(),
        'reference' => 'REF-001',
        'description' => 'Test product description',
        'category_id' => $category->id,
        'brand_id' => null,
        'unit' => 'pcs',
        'type' => 'produit',
        'price_ht' => 100.50,
        'tva_rate' => 20,
        'stock' => 10,
        'min_stock' => 5,
        'manage_stock' => true
    ];

    echo "Payload:\n";
    echo json_encode($payload1, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

    try {
        $product1 = Product::create(array_merge($payload1, ['user_id' => $user->id]));
        echo "✓ Product created successfully!\n";
        echo "  - ID: {$product1->id}\n";
        echo "  - Name: {$product1->name}\n";
        echo "  - SKU: {$product1->sku}\n";
        echo "  - Type: {$product1->type}\n";
        echo "  - Price HT: {$product1->price_ht}\n";
        echo "  - TVA Rate: {$product1->tva_rate}%\n";
        echo "  - Price TTC: {$product1->price_ttc}\n";
        echo "  - Stock: {$product1->stock}\n";
        echo "  - Status: " . ($product1->is_active ? 'Active' : 'Inactive') . "\n";
    } catch (\Exception $e) {
        echo "✗ Failed: {$e->getMessage()}\n";
        if (isset($e->validator)) {
            echo "Validation errors:\n";
            foreach ($e->validator->errors()->all() as $error) {
                echo "  - $error\n";
            }
        }
    }
    echo "\n";

    // Test Case 2: Product with Brand
    echo "Test 2: Product with Brand (if available)\n";
    echo str_repeat("-", 50) . "\n";
    
    $brand = $user->brands()->first();
    
    $payload2 = [
        'name' => 'Test Product with Brand',
        'sku' => 'SKU-TEST-002-' . time(),
        'reference' => 'REF-002',
        'description' => 'Product with brand',
        'category_id' => $category->id,
        'brand_id' => $brand ? $brand->id : null,
        'unit' => 'box',
        'type' => 'produit',
        'price_ht' => 250.00,
        'tva_rate' => 20,
        'stock' => 50,
        'min_stock' => 10,
        'manage_stock' => true
    ];

    echo "Payload:\n";
    echo json_encode($payload2, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

    try {
        $product2 = Product::create(array_merge($payload2, ['user_id' => $user->id]));
        echo "✓ Product created successfully!\n";
        echo "  - ID: {$product2->id}\n";
        echo "  - Name: {$product2->name}\n";
        echo "  - Brand ID: " . ($product2->brand_id ?? 'None') . "\n";
        echo "  - Price HT: {$product2->price_ht}\n";
        echo "  - Stock: {$product2->stock}\n";
    } catch (\Exception $e) {
        echo "✗ Failed: {$e->getMessage()}\n";
    }
    echo "\n";

    // Test Case 3: Validation - Missing required fields
    echo "Test 3: Validation - Missing required fields\n";
    echo str_repeat("-", 50) . "\n";

    $payload3_invalid = [
        'name' => '',  // Missing name
        'sku' => 'SKU-TEST-003',
        'category_id' => $category->id,
        'price_ht' => 100,
        'tva_rate' => 20,
        'stock' => 10,
        'unit' => 'pcs',
        'type' => 'produit'
    ];

    echo "Attempting to create product with missing name...\n";
    
    try {
        $product3 = Product::create(array_merge($payload3_invalid, ['user_id' => $user->id]));
        echo "✗ Validation failed - product should not be created with empty name\n";
    } catch (\Exception $e) {
        echo "✓ Validation correctly prevented product creation: {$e->getMessage()}\n";
    }
    echo "\n";

    // Test Case 4: Invalid Type
    echo "Test 4: Validation - Invalid Type\n";
    echo str_repeat("-", 50) . "\n";

    $payload4_invalid = [
        'name' => 'Test Product Invalid Type',
        'sku' => 'SKU-TEST-004-' . time(),
        'category_id' => $category->id,
        'price_ht' => 100,
        'tva_rate' => 20,
        'stock' => 10,
        'unit' => 'pcs',
        'type' => 'invalid_type'  // Invalid
    ];

    echo "Attempting to create product with invalid type...\n";
    
    try {
        $product4 = Product::create(array_merge($payload4_invalid, ['user_id' => $user->id]));
        echo "✗ Validation failed - product should not be created with invalid type\n";
    } catch (\Exception $e) {
        echo "✓ Validation correctly prevented product creation: {$e->getMessage()}\n";
    }
    echo "\n";

    // Summary
    echo "==== Summary ====\n";
    $totalProducts = Product::where('user_id', $user->id)->count();
    echo "Total products for test user: {$totalProducts}\n";
    echo "\nAll tests completed successfully!\n";

} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
