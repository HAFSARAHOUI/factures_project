<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Brand;
use App\Models\User;
use Illuminate\Support\Str;

class BrandSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Get the first few users to assign brands to them
        $users = User::take(3)->get();

        if ($users->isEmpty()) {
            $this->command->warn("No users found. Please run UserSeeder first.");
            return;
        }

        $sampleBrands = [
            [
                'name' => 'Apple',
                'fournisseur' => 'Apple Inc. Distribution',
                'description' => 'Produits électroniques grand public et logiciels.',
                'website' => 'https://www.apple.com',
                'country' => 'USA',
                'contact_email' => 'sales@apple.com',
            ],
            [
                'name' => 'Samsung',
                'fournisseur' => 'Samsung Electronics Europe',
                'description' => 'Leader mondial en technologie et électronique.',
                'website' => 'https://www.samsung.com',
                'country' => 'Corée du Sud',
                'contact_email' => 'support@samsung.com',
            ],
            [
                'name' => 'Logitech',
                'fournisseur' => 'Logitech France SAS',
                'description' => 'Périphériques informatiques et accessoires.',
                'website' => 'https://www.logitech.com',
                'country' => 'Suisse',
                'contact_email' => 'contact@logitech.fr',
            ],
            [
                'name' => 'HP',
                'fournisseur' => 'Hewlett-Packard Morocco',
                'description' => 'Ordinateurs, imprimantes et solutions graphiques.',
                'website' => 'https://www.hp.com',
                'country' => 'USA',
                'contact_email' => 'info@hp.ma',
            ],
            [
                'name' => 'Nike',
                'fournisseur' => 'Nike Global Trading',
                'description' => 'Équipements et vêtements de sport.',
                'website' => 'https://www.nike.com',
                'country' => 'USA',
                'contact_email' => 'b2b@nike.com',
            ],
            [
                'name' => 'Josera',
                'fournisseur' => 'Josera Petfood GmbH',
                'description' => 'Aliments de haute qualité pour animaux.',
                'website' => 'https://www.josera.com',
                'country' => 'Allemagne',
                'contact_email' => 'export@josera.de',
            ],
        ];

        foreach ($users as $user) {
            foreach ($sampleBrands as $index => $brandData) {
                // Utiliser updateOrCreate pour éviter les doublons (user_id, name)
                Brand::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'name'    => $brandData['name'],
                    ],
                    [
                        'fournisseur'   => $brandData['fournisseur'],
                        'description'   => $brandData['description'],
                        'website'       => $brandData['website'],
                        'country'       => $brandData['country'],
                        'contact_email' => $brandData['contact_email'],
                        'contact_phone' => '+212 600 000 00' . $index,
                        'sort_order'    => $index,
                        'is_active'     => true,
                    ]
                );
            }
        }

        $this->command->info('Brands seeded successfully!');
    }
}