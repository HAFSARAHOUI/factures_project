<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add 'converti' to the statut enum
        DB::statement("
            ALTER TABLE devis 
            MODIFY COLUMN statut 
            ENUM('brouillon', 'envoye', 'valide', 'refuse', 'converti') 
            DEFAULT 'brouillon'
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove 'converti' from the enum (rollback)
        DB::statement("
            ALTER TABLE devis 
            MODIFY COLUMN statut 
            ENUM('brouillon', 'envoye', 'valide', 'refuse') 
            DEFAULT 'brouillon'
        ");
    }
};