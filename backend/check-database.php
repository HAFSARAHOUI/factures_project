<?php

$databases_to_check = [
    'invoice' => ['host' => 'localhost', 'user' => 'root', 'password' => ''],
    'factures' => ['host' => 'localhost', 'user' => 'root', 'password' => '']
];

echo "Checking which databases exist and have products table:\n\n";

foreach ($databases_to_check as $db_name => $credentials) {
    echo "Checking database: $db_name\n";
    echo str_repeat("-", 50) . "\n";
    
    try {
        $conn = new mysqli($credentials['host'], $credentials['user'], $credentials['password'], $db_name);
        if ($conn->connect_error) {
            echo "❌ Cannot connect: " . $conn->connect_error . "\n";
        } else {
            $result = $conn->query("SHOW TABLES");
            if ($result) {
                $tables = [];
                while ($row = $result->fetch_assoc()) {
                    $tables[] = current($row);
                }
                
                echo "✅ Connected successfully\n";
                echo "   Tables (" . count($tables) . "): " . implode(", ", array_slice($tables, 0, 5)) . (count($tables) > 5 ? "..." : "") . "\n";
                
                if (in_array('products', $tables)) {
                    echo "   ✅ products table EXISTS\n";
                    
                    // Check columns
                    $result2 = $conn->query("DESCRIBE products");
                    $columns = [];
                    while ($row = $result2->fetch_assoc()) {
                        $columns[] = $row['Field'];
                    }
                    echo "   Columns: " . implode(", ", array_slice($columns, 0, 5)) . "...\n";
                } else {
                    echo "   ❌ products table NOT FOUND\n";
                }
            } else {
                echo "❌ Cannot query tables: " . $conn->error . "\n";
            }
            $conn->close();
        }
    } catch (Exception $e) {
        echo "❌ Error: " . $e->getMessage() . "\n";
    }
    echo "\n";
}

// Also check Laravel config
echo "Laravel Configuration:\n";
echo str_repeat("=", 50) . "\n";

$env_file = __DIR__ . '/.env';
if (file_exists($env_file)) {
    $lines = file($env_file);
    foreach ($lines as $line) {
        if (strpos($line, 'DB_') === 0) {
            echo trim($line) . "\n";
        }
    }
} else {
    echo "❌ .env file not found\n";
}
?>
