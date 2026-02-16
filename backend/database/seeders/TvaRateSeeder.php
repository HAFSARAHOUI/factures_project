<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TvaRate;

class TvaRateSeeder extends Seeder
{
    public function run(): void
    {
        // Utiliser updateOrCreate pour rendre le seeder idempotent
        TvaRate::updateOrCreate(
            [
                'user_id' => 1,
                'name' => 'TVA Standard', // clé de recherche pour éviter les doublons
            ],
            [
                'rate' => 20,
                'is_default' => true,
            ]
        );

        TvaRate::updateOrCreate(
            [
                'user_id' => 1,
                'name' => 'TVA Réduite',
            ],
            [
                'rate' => 10,
                'is_default' => false,
            ]
        );
    }
}
