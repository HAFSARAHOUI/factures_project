<?php

use App\Models\Attribute;
use App\Models\User;

require 'vendor/autoload.php';
require 'bootstrap/app.php';

$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Http\Kernel')->handle(
    $request = Illuminate\Http\Request::capture()
);

// Get a user
$user = User::find(1);

if (!$user) {
    echo "No user found with ID 1\n";
    exit;
}

echo "User found: " . $user->email . "\n";
echo "\n=== Existing Attributes for this user ===\n";

$attrs = Attribute::where('user_id', $user->id)->get();
foreach ($attrs as $attr) {
    echo "- " . $attr->code . " (" . $attr->name . ")\n";
}

echo "\n=== Testing new attribute creation ===\n";

// Test creating a new attribute
try {
    $newAttr = Attribute::create([
        'user_id' => $user->id,
        'name' => 'Test Weight',
        'code' => 'test_weight_' . time(),
        'type' => 'select',
        'is_filterable' => true,
    ]);
    
    echo "✓ Attribute created successfully: " . $newAttr->code . "\n";
    echo "  ID: " . $newAttr->id . "\n";
    echo "  Name: " . $newAttr->name . "\n";
} catch (\Exception $e) {
    echo "✗ Error creating attribute:\n";
    echo "  " . $e->getMessage() . "\n";
    if (method_exists($e, 'getTraceAsString')) {
        echo "  " . $e->getTraceAsString() . "\n";
    }
}

echo "\n";
?>
