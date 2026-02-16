<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UsersTableSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Super Admin',
                'email' => 'admin@invoice.com',
                'password' => 'Admin@123',
                'role' => 'administrateur',
                'company_name' => 'Invoice Solutions',
                'ice' => '001122334455',
                'rc' => '123456',
                'if' => '789012',
                'patente' => '345678',
                'cnss' => '901234',
                'address' => '123 Rue Mohamed V, Casablanca',
                'phone' => '+212600000000',
            ],
            [
                'name' => 'Comptable User',
                'email' => 'comptable@invoice.com',
                'password' => 'Comptable@123',
                'role' => 'comptable',
                'company_name' => 'Accounting Dept',
                'phone' => '+212600000001',
            ],
            [
                'name' => 'Demo User',
                'email' => 'demo@invoice.com',
                'password' => 'Demo@123',
                'role' => 'utilisateur',
                'company_name' => 'Demo Company',
                'phone' => '+212600000002',
            ],
            [
                'name' => 'Commercial User',
                'email' => 'commercial@invoice.com',
                'password' => 'Commercial@123',
                'role' => 'commercial',
                'company_name' => 'Sales Dept',
                'phone' => '+212600000003',
            ],
            [
                'name' => 'RH User',
                'email' => 'rh@invoice.com',
                'password' => 'Rh@123',
                'role' => 'rh',
                'company_name' => 'HR Dept',
                'phone' => '+212600000004',
            ],
        ];

        foreach ($users as $userData) {
            $password = $userData['password'];
            unset($userData['password']);

            // Ensure we only store valid enum values in users.role
            // Allowed values: administrateur, utilisateur, comptable
            if (!in_array($userData['role'], ['administrateur', 'utilisateur', 'comptable'], true)) {
                $userData['role'] = 'utilisateur';
            }

            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                array_merge($userData, [
                    'password' => Hash::make($password),
                    'email_verified_at' => now(),
                ])
            );

            $this->command->info("✓ {$userData['role']}: {$userData['email']} (Password: {$password})");
        }

        $this->command->info('');
        $this->command->info('=================================');
        $this->command->info('All users seeded successfully!');
        $this->command->info('=================================');
    }
}