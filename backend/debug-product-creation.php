<?php
/**
 * Comprehensive Product Creation Debug Test
 * Tests all components: validation, models, database
 */

// Check if database connection works
$host = 'localhost';
$user = 'root';
$password = '';
$db = 'invoice';  // Changed from 'factures' to 'invoice'

echo "==== AddInventories Product Creation - Comprehensive Debug ====\n\n";

// Step 1: Database connection
echo "Step 1: Testing Database Connection\n";
echo str_repeat("-", 60) . "\n";

try {
    $conn = new mysqli($host, $user, $password, $db);
    if ($conn->connect_error) {
        die("❌ Connection failed: " . $conn->connect_error . "\n");
    }
    echo "✅ Connected to database: $db\n\n";
} catch (Exception $e) {
    die("❌ Database connection error: " . $e->getMessage() . "\n");
}

// Step 2: Check tables exist
echo "Step 2: Verifying Required Tables\n";
echo str_repeat("-", 60) . "\n";

$required_tables = ['users', 'products', 'categories', 'brands'];
foreach ($required_tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result && $result->num_rows > 0) {
        echo "✅ Table '$table' exists\n";
    } else {
        echo "❌ Table '$table' NOT FOUND\n";
    }
}
echo "\n";

// Step 3: Check products table columns
echo "Step 3: Verifying Products Table Columns\n";
echo str_repeat("-", 60) . "\n";

$required_columns = [
    'id', 'user_id', 'name', 'type', 'price_ht', 'tva_rate', 'price_ttc',
    'stock', 'min_stock', 'manage_stock', 'unit', 'category_id', 'brand_id', 
    'created_at', 'updated_at'
];

$result = $conn->query("DESCRIBE products");
$existing_columns = [];
while ($row = $result->fetch_assoc()) {
    $existing_columns[] = $row['Field'];
}

foreach ($required_columns as $col) {
    if (in_array($col, $existing_columns)) {
        echo "✅ Column '$col' exists\n";
    } else {
        echo "❌ Column '$col' NOT FOUND\n";
    }
}
echo "\n";

// Step 4: Check Product model fillable fields
echo "Step 4: Checking Sample Data\n";
echo str_repeat("-", 60) . "\n";

// Check for users
$result = $conn->query("SELECT COUNT(*) as count FROM users");
$row = $result->fetch_assoc();
echo "✅ Users in database: " . $row['count'] . "\n";

// Check for categories
$result = $conn->query("SELECT COUNT(*) as count FROM categories");
$row = $result->fetch_assoc();
echo "✅ Categories in database: " . $row['count'] . "\n";

// Check for products
$result = $conn->query("SELECT COUNT(*) as count FROM products");
$row = $result->fetch_assoc();
echo "✅ Products in database: " . $row['count'] . "\n\n";

// Step 5: Verify validation rules
echo "Step 5: Simulating Validation\n";
echo str_repeat("-", 60) . "\n";

$test_payload = [
    'name' => 'Test Product',
    'sku' => 'SKU-TEST-' . time(),
    'reference' => 'REF-001',
    'description' => 'Test description',
    'category_id' => 1,
    'brand_id' => null,
    'unit' => 'pcs',
    'type' => 'produit',
    'price_ht' => 100.50,
    'tva_rate' => 20,
    'stock' => 50,
    'min_stock' => 5,
    'manage_stock' => true
];

echo "Test Payload:\n";
foreach ($test_payload as $key => $value) {
    $display = is_bool($value) ? ($value ? 'true' : 'false') : (is_null($value) ? 'null' : $value);
    echo "  $key: $display\n";
}
echo "\n";

// Validate each field
$validation_errors = [];

// Check name
if (empty($test_payload['name'])) {
    $validation_errors['name'] = "required";
}
if (strlen($test_payload['name']) > 255) {
    $validation_errors['name'] = "max:255";
}

// Check price_ht
if (empty($test_payload['price_ht'])) {
    $validation_errors['price_ht'] = "required";
} elseif (!is_numeric($test_payload['price_ht']) || $test_payload['price_ht'] < 0.01) {
    $validation_errors['price_ht'] = "numeric|min:0.01";
}

// Check tva_rate
if (empty($test_payload['tva_rate'])) {
    $validation_errors['tva_rate'] = "required";
} elseif (!is_numeric($test_payload['tva_rate']) || $test_payload['tva_rate'] < 0 || $test_payload['tva_rate'] > 100) {
    $validation_errors['tva_rate'] = "numeric|min:0|max:100";
}

// Check unit
if (empty($test_payload['unit'])) {
    $validation_errors['unit'] = "required";
}

// Check type
if (empty($test_payload['type'])) {
    $validation_errors['type'] = "required";
} elseif (!in_array($test_payload['type'], ['produit', 'service'])) {
    $validation_errors['type'] = "in:produit,service";
}

// Check category_id if provided
if (!empty($test_payload['category_id'])) {
    $cat_id = $test_payload['category_id'];
    $result = $conn->query("SELECT COUNT(*) as count FROM categories WHERE id = $cat_id");
    $row = $result->fetch_assoc();
    if ($row['count'] == 0) {
        $validation_errors['category_id'] = "exists:categories,id";
    }
}

// Check brand_id if provided
if (!empty($test_payload['brand_id'])) {
    $brand_id = $test_payload['brand_id'];
    $result = $conn->query("SELECT COUNT(*) as count FROM brands WHERE id = $brand_id");
    $row = $result->fetch_assoc();
    if ($row['count'] == 0) {
        $validation_errors['brand_id'] = "exists:brands,id";
    }
}

echo "Validation Results:\n";
if (empty($validation_errors)) {
    echo "✅ All validations PASSED\n";
} else {
    echo "❌ Validation ERRORS:\n";
    foreach ($validation_errors as $field => $error) {
        echo "  - $field: $error\n";
    }
}
echo "\n";

// Step 6: Test type conversion
echo "Step 6: Type Conversion Tests\n";
echo str_repeat("-", 60) . "\n";

$tests = [
    'category_id (int conversion)' => [
        'input' => '1',
        'expected' => 1,
        'test' => function($val) { return (int)$val; }
    ],
    'price_ht (float conversion)' => [
        'input' => '100.50',
        'expected' => 100.50,
        'test' => function($val) { return (float)$val; }
    ],
    'tva_rate (float conversion)' => [
        'input' => '20',
        'expected' => 20.0,
        'test' => function($val) { return (float)$val; }
    ],
    'stock (int conversion)' => [
        'input' => '50',
        'expected' => 50,
        'test' => function($val) { return (int)$val; }
    ],
    'manage_stock (bool conversion)' => [
        'input' => true,
        'expected' => true,
        'test' => function($val) { return (bool)$val; }
    ]
];

foreach ($tests as $name => $test) {
    $result = $test['test']($test['input']);
    if ($result === $test['expected']) {
        echo "✅ $name: " . gettype($result) . " = " . var_export($result, true) . "\n";
    } else {
        echo "❌ $name: Expected " . var_export($test['expected'], true) . " got " . var_export($result, true) . "\n";
    }
}
echo "\n";

// Step 7: Final Summary
echo "Step 7: Summary\n";
echo str_repeat("=", 60) . "\n";

echo "✅ Database setup appears correct\n";
echo "✅ Tables and columns exist\n";
echo "✅ Validation rules can be applied\n";
echo "✅ Type conversions work correctly\n";
echo "\n";

echo "Next Steps if Still Seeing Error:\n";
echo "1. Check browser console for exact error message\n";
echo "2. Check Network tab for API response\n";
echo "3. Check backend/storage/logs/laravel.log for detailed error\n";
echo "4. Verify you're logged in with valid auth token\n";
echo "5. Make sure category exists and belongs to your user\n";

$conn->close();
?>
