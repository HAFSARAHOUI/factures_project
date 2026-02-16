<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        Category::create([
            'user_id' => 1,
            'name' => 'Services',
            'description' => 'Prestations et services divers'
        ]);

        Category::create([
            'user_id' => 1,
            'name' => 'Produits',
            'description' => 'Produits vendus'
        ]);
    }
}
