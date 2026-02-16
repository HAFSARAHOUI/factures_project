<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            
            UsersTableSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
           // ClientSeeder::class,
            TvaRateSeeder::class,
            SettingsSeeder::class,
            BrandSeeder::class,
            RolePermissionSeeder::class,
        ]);
    }
}
