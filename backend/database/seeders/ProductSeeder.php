<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\User;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();
        
        if ($users->isEmpty()) {
            echo "⚠️  No users found. Please create a user first.\n";
            return;
        }

        foreach ($users as $user) {
            // Skip if user already has products
            if (Product::where('user_id', $user->id)->exists()) {  // Changed from company_id
                echo "⚠️  User {$user->email} already has products. Skipping.\n";
                continue;
            }

            echo "ℹ️  Creating products for: {$user->email} (ID: {$user->id})\n";
            $this->createProductsForUser($user->id);
        }
    }

    private function createProductsForUser($userId)
    {
        Product::create([
            'user_id' => $userId,  // Changed from company_id
            'category_id' => 1,
            'name' => 'Service de Développement Web',
            'description' => 'Création de sites web professionnels',
            'price_ht' => 2000.00,
            'tva_rate' => 20,
            'unit' => 'service',
            'type' => 'service',
            'stock' => 0,
            'manage_stock' => false
        ]);

        Product::create([
            'user_id' => $userId,  // Changed from company_id
            'category_id' => 2,
            'name' => 'Laptop HP Probook',
            'reference'=>'HP-M203DW-PRT',
            'description' => 'Ordinateur portable professionnel',
            'price_ht' => 9000.00,
            'tva_rate' => 20,
            'unit' => 'pièce',
            'type' => 'produit',
            'stock' => 10,
            'manage_stock' => true
        ]);

        Product::create([
            'user_id' => $userId,  // Changed from company_id
            'category_id' => 1,
            'name' => 'Consultation IT',
            'reference'=>'HP-M203DW-PRT',
            'description' => 'Service de consultation en technologie',
            'price_ht' => 500.00,
            'tva_rate' => 20,
            'unit' => 'heure',
            'type' => 'service',
            'stock' => 0,
            'manage_stock' => false
        ]);

        Product::create([
            'user_id' => $userId,  // Changed from company_id
            'category_id' => 2,
            'name' => 'Souris Logitech MX Master 3',
            'reference'=>'HP-M203DW-PRT',
            'description' => 'Souris ergonomique sans fil',
            'price_ht' => 850.00,
            'tva_rate' => 20,
            'unit' => 'pièce',
            'type' => 'produit',
            'stock' => 25,
            'manage_stock' => true
        ]);

        echo "✅ Successfully created 4 products for user ID: {$userId}\n";
    }
}