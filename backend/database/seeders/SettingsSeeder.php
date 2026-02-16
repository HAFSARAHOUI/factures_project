<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        Setting::updateOrCreate(
            ['user_id' => 1], // condition

            [ // valeurs à mettre à jour ou créer
                'company_name'   => 'My Company',
                'company_email'  => 'admin@example.com',
                'company_phone'  => '+212600000000',
                'currency'       => 'MAD',
                'tax_rate'       => 20,
                'invoice_prefix' => 'INV-',
            ]
        );
    }
}
