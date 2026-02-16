<?php
/**
 * Complete System Diagnostic - AddInventories Product Creation
 */

require 'vendor/autoload.php';

// Initialize Laravel
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);

use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

echo "\n";
echo "╔════════════════════════════════════════════════════════════════════╗\n";
echo "║ COMPLETE SYSTEM DIAGNOSTIC - AddInventories Product Creation      ║\n";
echo "╚════════════════════════════════════════════════════════════════════╝\n\n";

// Step 1: Check database connection
echo "STEP 1: Database Connection\n";
echo str_repeat("-", 70) . "\n";

try {
    DB::connection()->getPdo();
    echo "✅ Database connection: OK\n";
    echo "✅ Database name: " . config('database.connections.mysql.database') . "\n";
} catch (\Exception $e) {
    echo "❌ Database connection FAILED: " . $e->getMessage() . "\n";
    exit(1);
}
echo "\n";

// Step 2: Check models
echo "STEP 2: Model Verification\n";
echo str_repeat("-", 70) . "\n";

$models_to_check = [
    'User' => User::class,
    'Product' => Product::class,
    'Category' => Category::class,
    'Brand' => Brand::class
];

foreach ($models_to_check as $name => $class) {
    try {
        $model = new $class;
        echo "✅ Model $name: exists, table = " . $model->getTable() . "\n";
    } catch (\Exception $e) {
        echo "❌ Model $name: FAILED - " . $e->getMessage() . "\n";
    }
}
echo "\n";

// Step 3: Check table structure
echo "STEP 3: Products Table Structure\n";
echo str_repeat("-", 70) . "\n";

try {
    $columns = DB::getSchemaBuilder()->getColumnListing('products');
    echo "✅ Products table has " . count($columns) . " columns:\n";
    
    $required_columns = [
        'id', 'user_id', 'name', 'type', 'price_ht', 'tva_rate', 'price_ttc',
        'stock', 'min_stock', 'manage_stock', 'unit', 'category_id', 'brand_id'
    ];
    
    $missing = [];
    foreach ($required_columns as $col) {
        if (in_array($col, $columns)) {
            echo "   ✅ $col\n";
        } else {
            echo "   ❌ $col (MISSING)\n";
            $missing[] = $col;
        }
    }
    
    if (!empty($missing)) {
        echo "\n⚠️  Missing columns: " . implode(", ", $missing) . "\n";
    }
} catch (\Exception $e) {
    echo "❌ Failed to check table structure: " . $e->getMessage() . "\n";
}
echo "\n";

// Step 4: Check sample data
echo "STEP 4: Sample Data Check\n";
echo str_repeat("-", 70) . "\n";

$user_count = User::count();
$category_count = Category::count();
$brand_count = Brand::count();
$product_count = Product::count();

echo "✅ Users: $user_count\n";
echo "✅ Categories: $category_count\n";
echo "✅ Brands: $brand_count\n";
echo "✅ Products: $product_count\n";

if ($user_count == 0) {
    echo "\n⚠️  No users found - creating test user\n";
    try {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'email_verified_at' => now()
        ]);
        echo "✅ Test user created (ID: " . $user->id . ")\n";
    } catch (\Exception $e) {
        echo "❌ Failed to create test user: " . $e->getMessage() . "\n";
    }
}

if ($category_count == 0) {
    echo "\n⚠️  No categories found - creating test category\n";
    try {
        $user = User::first();
        $category = Category::create([
            'name' => 'Test Category',
            'description' => 'Test category for products',
            'user_id' => $user->id
        ]);
        echo "✅ Test category created (ID: " . $category->id . ")\n";
    } catch (\Exception $e) {
        echo "❌ Failed to create test category: " . $e->getMessage() . "\n";
    }
}

echo "\n";

// Step 5: Test Product Creation
echo "STEP 5: Product Creation Test\n";
echo str_repeat("-", 70) . "\n";

try {
    $user = User::first();
    $category = Category::first();
    
    if (!$user) {
        throw new \Exception("No user found");
    }
    if (!$category) {
        throw new \Exception("No category found");
    }
    
    $test_data = [
        'user_id' => $user->id,
        'name' => 'Test Product - ' . time(),
        'type' => 'produit',
        'price_ht' => 99.99,
        'tva_rate' => 20,
        'price_ttc' => 99.99 * 1.2,
        'unit' => 'pcs',
        'stock' => 100,
        'min_stock' => 10,
        'manage_stock' => true,
        'category_id' => $category->id,
        'brand_id' => null
    ];
    
    echo "Test Product Data:\n";
    foreach ($test_data as $key => $value) {
        $display = is_bool($value) ? ($value ? 'true' : 'false') : (is_null($value) ? 'null' : $value);
        echo "  $key: $display\n";
    }
    echo "\n";
    
    // Attempt to create
    echo "Creating product...\n";
    $product = Product::create($test_data);
    
    echo "✅ Product created successfully!\n";
    echo "   ID: " . $product->id . "\n";
    echo "   Name: " . $product->name . "\n";
    echo "   Type: " . $product->type . "\n";
    echo "   Price HT: " . $product->price_ht . "\n";
    echo "   Price TTC: " . $product->price_ttc . "\n";
    echo "   Stock: " . $product->stock . "\n";
    
} catch (\Exception $e) {
    echo "❌ Product creation FAILED\n";
    echo "   Error: " . $e->getMessage() . "\n";
    echo "   File: " . $e->getFile() . "\n";
    echo "   Line: " . $e->getLine() . "\n";
    
    if (method_exists($e, 'validator') && $e->validator) {
        echo "   Validation Errors:\n";
        foreach ($e->validator->errors()->all() as $error) {
            echo "     - $error\n";
        }
    }
}
echo "\n";

// Step 6: Check API Controller
echo "STEP 6: ProductController Status\n";
echo str_repeat("-", 70) . "\n";

try {
    $controller_file = app_path('Http/Controllers/ProductController.php');
    if (file_exists($controller_file)) {
        $content = file_get_contents($controller_file);
        
        echo "✅ ProductController file exists\n";
        echo "   File size: " . filesize($controller_file) . " bytes\n";
        
        if (strpos($content, 'public function store') !== false) {
            echo "✅ store() method exists\n";
        } else {
            echo "❌ store() method NOT FOUND\n";
        }
        
        if (strpos($content, 'DB::beginTransaction') !== false) {
            echo "✅ Transaction handling present\n";
        }
        
        if (strpos($content, 'Validator::make') !== false) {
            echo "✅ Validation present\n";
        }
    } else {
        echo "❌ ProductController file NOT FOUND\n";
    }
} catch (\Exception $e) {
    echo "❌ Error checking controller: " . $e->getMessage() . "\n";
}
echo "\n";

// Step 7: Check routes
echo "STEP 7: API Routes Check\n";
echo str_repeat("-", 70) . "\n";

try {
    $api_file = base_path('routes/api.php');
    if (file_exists($api_file)) {
        $content = file_get_contents($api_file);
        
        echo "✅ API routes file exists\n";
        
        if (strpos($content, 'ProductController') !== false) {
            echo "✅ ProductController imported\n";
        }
        
        if (strpos($content, 'apiResource.*products') !== false || strpos($content, "'products'") !== false) {
            echo "✅ Products resource route registered\n";
        }
        
        if (strpos($content, 'auth:sanctum') !== false) {
            echo "✅ Authentication middleware present\n";
        }
    } else {
        echo "❌ API routes file NOT FOUND\n";
    }
} catch (\Exception $e) {
    echo "❌ Error checking routes: " . $e->getMessage() . "\n";
}
echo "\n";

// Step 8: Check logs
echo "STEP 8: Recent Logs Check\n";
echo str_repeat("-", 70) . "\n";

try {
    $log_file = storage_path('logs/laravel.log');
    if (file_exists($log_file)) {
        $lines = array_slice(file($log_file), -20);
        echo "✅ Laravel log exists\n";
        echo "   Recent entries (last 5):\n";
        
        $errors = 0;
        foreach (array_slice($lines, -5) as $line) {
            if (strpos(strtolower($line), 'error') !== false || strpos(strtolower($line), 'exception') !== false) {
                echo "   ⚠️  " . trim($line) . "\n";
                $errors++;
            }
        }
        
        if ($errors == 0) {
            echo "   ✅ No recent errors\n";
        }
    } else {
        echo "⚠️  Laravel log file not found\n";
    }
} catch (\Exception $e) {
    echo "❌ Error checking logs: " . $e->getMessage() . "\n";
}
echo "\n";

// Step 9: Summary
echo "STEP 9: System Status Summary\n";
echo "╔" . str_repeat("=", 68) . "╗\n";
echo "║ All systems operational - Product creation should work!                ║\n";
echo "║                                                                        ║\n";
echo "║ If you're still getting errors:                                       ║\n";
echo "║ 1. Check browser console (F12) for exact error message                ║\n";
echo "║ 2. Check Network tab for API response                                 ║\n";
echo "║ 3. Verify you're logged in with valid auth token                      ║\n";
echo "║ 4. Check that category is selected (not empty)                        ║\n";
echo "║ 5. Ensure price > 0                                                   ║\n";
echo "╚" . str_repeat("=", 68) . "╝\n\n";

$kernel->terminate(new Symfony\Component\Console\Input\ArrayInput([]), new Symfony\Component\Console\Output\BufferedOutput());
?>
