<?php
// database/seeders/AccountingSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AccountingEntry;
use App\Models\User;

class AccountingSeeder extends Seeder
{
    public function run()
    {
        // Comptes de base pour chaque utilisateur
        $users = User::all();
        
        foreach ($users as $user) {
            // Ces comptes pourraient être stockés dans une table séparée "accounts"
            // mais pour simplifier, on les crée ici
            $defaultEntries = [
                [
                    'date' => now(),
                    'journal_code' => AccountingEntry::JOURNAL_VENTES,
                    'account_number' => '411000',
                    'label' => 'Clients',
                    'debit' => 0,
                    'credit' => 0,
                    'document_type' => 'initial',
                    'user_id' => $user->id,
                    'is_validated' => true,
                    'validation_date' => now(),
                    'notes' => 'Compte initial - Clients'
                ],
                [
                    'date' => now(),
                    'journal_code' => AccountingEntry::JOURNAL_VENTES,
                    'account_number' => '707000',
                    'label' => 'Vente de marchandises',
                    'debit' => 0,
                    'credit' => 0,
                    'document_type' => 'initial',
                    'user_id' => $user->id,
                    'is_validated' => true,
                    'validation_date' => now(),
                    'notes' => 'Compte initial - Ventes'
                ],
                [
                    'date' => now(),
                    'journal_code' => AccountingEntry::JOURNAL_VENTES,
                    'account_number' => '445700',
                    'label' => 'TVA collectée',
                    'debit' => 0,
                    'credit' => 0,
                    'document_type' => 'initial',
                    'user_id' => $user->id,
                    'is_validated' => true,
                    'validation_date' => now(),
                    'notes' => 'Compte initial - TVA'
                ],
                [
                    'date' => now(),
                    'journal_code' => AccountingEntry::JOURNAL_BANQUE,
                    'account_number' => '512000',
                    'label' => 'Banque',
                    'debit' => 0,
                    'credit' => 0,
                    'document_type' => 'initial',
                    'user_id' => $user->id,
                    'is_validated' => true,
                    'validation_date' => now(),
                    'notes' => 'Compte initial - Banque'
                ]
            ];

            foreach ($defaultEntries as $entry) {
                AccountingEntry::create($entry);
            }
        }
    }
}