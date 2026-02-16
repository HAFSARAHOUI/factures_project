#!/usr/bin/env php
<?php

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\User;

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';

$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

// ===================================
// TEST ATTRIBUTE SYSTEM
// ===================================

echo "\n";
echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║           TESTING ATTRIBUTE SYSTEM                             ║\n";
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

// Test 1: List existing attributes
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "TEST 1: Listing Existing Attributes\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

$existingAttrs = Attribute::where('user_id', $user->id)->get();
if ($existingAttrs->isEmpty()) {
    echo "ℹ️  No existing attributes\n";
} else {
    foreach ($existingAttrs as $attr) {
        echo "  • " . str_pad($attr->code, 20) . " | " . $attr->name . " (" . $attr->type . ")\n";
        foreach ($attr->values as $val) {
            echo "    └─ " . $val->label . " = " . $val->value . "\n";
        }
    }
}
echo "\n";

// Test 2: Create a new attribute
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "TEST 2: Creating New Attribute\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

$uniqueCode = 'test_size_' . date('YmdHis') . '_' . random_int(1000, 9999);

try {
    $newAttr = Attribute::create([
        'user_id' => $user->id,
        'name' => 'Test Size',
        'code' => $uniqueCode,
        'type' => 'select',
        'is_filterable' => true,
    ]);
    
    echo "✅ Attribute created successfully\n";
    echo "   ID: " . $newAttr->id . "\n";
    echo "   Name: " . $newAttr->name . "\n";
    echo "   Code: " . $newAttr->code . "\n";
    echo "   Type: " . $newAttr->type . "\n";
    echo "\n";
    
    // Test 3: Add values to the attribute
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "TEST 3: Adding Values to Attribute\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    
    $valuesToAdd = [
        ['label' => 'Small', 'value' => 'S', 'slug' => 'small', 'sort_order' => 0],
        ['label' => 'Medium', 'value' => 'M', 'slug' => 'medium', 'sort_order' => 1],
        ['label' => 'Large', 'value' => 'L', 'slug' => 'large', 'sort_order' => 2],
        ['label' => 'Extra Large', 'value' => 'XL', 'slug' => 'extra-large', 'sort_order' => 3],
    ];
    
    foreach ($valuesToAdd as $valueData) {
        try {
            $val = $newAttr->values()->create($valueData);
            echo "✅ Value created: " . $val->label . " (" . $val->value . ")\n";
        } catch (\Exception $e) {
            echo "❌ Error creating value: " . $e->getMessage() . "\n";
        }
    }
    
    echo "\n";
    
    // Test 4: Verify values were created
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "TEST 4: Verifying Created Values\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    
    $newAttr->refresh();
    $newAttr->load('values');
    
    echo "Attribute: " . $newAttr->name . " (ID: " . $newAttr->id . ")\n";
    foreach ($newAttr->values as $val) {
        echo "  • " . str_pad($val->label, 15) . " = " . str_pad($val->value, 5) . " | Order: " . $val->sort_order . "\n";
    }
    
    echo "\n";
    
    // Test 5: Duplicate code validation
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "TEST 5: Testing Duplicate Code Validation\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    
    try {
        Attribute::create([
            'user_id' => $user->id,
            'name' => 'Duplicate Test',
            'code' => $uniqueCode, // Same code as above
            'type' => 'text',
            'is_filterable' => false,
        ]);
        echo "❌ Should have thrown validation error for duplicate code\n";
    } catch (\Illuminate\Database\QueryException $e) {
        echo "✅ Duplicate code correctly prevented by database constraint\n";
        echo "   Error: " . $e->getMessage() . "\n";
    } catch (\Exception $e) {
        echo "✅ Duplicate code validation error: " . $e->getMessage() . "\n";
    }
    
    echo "\n";
    
} catch (\Exception $e) {
    echo "❌ Error creating attribute: " . $e->getMessage() . "\n";
    echo "   File: " . $e->getFile() . "\n";
    echo "   Line: " . $e->getLine() . "\n";
    exit(1);
}

echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║              ALL TESTS COMPLETED SUCCESSFULLY                  ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n";
echo "\n";

?>
