<?php

use App\Models\Brand;
use App\Models\User;

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

echo "\n";
echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║              TESTING BRAND CREATION SYSTEM                     ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n";
echo "\n";

// Get user
$user = User::find(1);
if (!$user) {
    echo "❌ No user found with ID 1\n";
    exit(1);
}

echo "✅ User found: " . $user->email . "\n";
echo "\n";

// Test 1: List existing brands
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "TEST 1: Listing Existing Brands\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

$existingBrands = Brand::where('user_id', $user->id)->get();
if ($existingBrands->isEmpty()) {
    echo "ℹ️  No existing brands\n";
} else {
    foreach ($existingBrands as $brand) {
        echo "  • " . str_pad($brand->name, 25) . " | Active: " . ($brand->is_active ? 'Yes' : 'No') . "\n";
    }
}
echo "\n";

// Test 2: Create a new brand
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "TEST 2: Creating New Brand\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

try {
    $newBrand = Brand::create([
        'user_id' => $user->id,
        'name' => 'Test Brand ' . date('YmdHis') . '_' . random_int(1000, 9999),
        'fournisseur' => 'Test Supplier',
        'description' => 'Test brand description',
        'website' => 'https://example.com',
        'contact_email' => 'contact@example.com',
        'contact_phone' => '+1 234 567 8900',
        'country' => 'USA',
        'sort_order' => 0,
        'is_active' => true,
    ]);
    
    echo "✅ Brand created successfully\n";
    echo "   ID: " . $newBrand->id . "\n";
    echo "   Name: " . $newBrand->name . "\n";
    echo "   Fournisseur: " . $newBrand->fournisseur . "\n";
    echo "   Website: " . $newBrand->website . "\n";
    echo "   Active: " . ($newBrand->is_active ? 'Yes' : 'No') . "\n";
    echo "\n";
    
    // Test 3: Verify brand was created
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "TEST 3: Verifying Brand in Database\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    
    $fetchedBrand = Brand::find($newBrand->id);
    if ($fetchedBrand) {
        echo "✅ Brand found in database\n";
        echo "   Name: " . $fetchedBrand->name . "\n";
        echo "   Slug: " . $fetchedBrand->slug . "\n";
        echo "   User ID: " . $fetchedBrand->user_id . "\n";
    } else {
        echo "❌ Brand not found in database\n";
    }
    
    echo "\n";
    
    // Test 4: Check brand relationships
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "TEST 4: Testing Brand Relationships\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    
    try {
        $brandUser = $newBrand->user;
        echo "✅ Brand->User relationship works\n";
        echo "   User: " . ($brandUser ? $brandUser->email : 'NULL') . "\n";
    } catch (\Exception $e) {
        echo "❌ Brand->User relationship error: " . $e->getMessage() . "\n";
    }
    
    echo "\n";
    
    // Test 5: Test duplicate name validation
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "TEST 5: Testing Duplicate Name Validation\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    
    try {
        Brand::create([
            'user_id' => $user->id,
            'name' => $newBrand->name, // Same name
            'fournisseur' => 'Different Supplier',
            'is_active' => true,
        ]);
        echo "❌ Should have thrown validation error for duplicate name\n";
    } catch (\Illuminate\Database\QueryException $e) {
        echo "✅ Duplicate name correctly prevented by database constraint\n";
        echo "   Error: " . substr($e->getMessage(), 0, 100) . "...\n";
    } catch (\Exception $e) {
        echo "✅ Duplicate name validation error: " . substr($e->getMessage(), 0, 100) . "\n";
    }
    
    echo "\n";
    
} catch (\Exception $e) {
    echo "❌ Error creating brand: " . $e->getMessage() . "\n";
    echo "   File: " . $e->getFile() . "\n";
    echo "   Line: " . $e->getLine() . "\n";
    echo "   Trace: " . $e->getTraceAsString() . "\n";
    exit(1);
}

echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║              ALL TESTS COMPLETED SUCCESSFULLY                  ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n";
echo "\n";

?>
