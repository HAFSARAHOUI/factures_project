<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Make roles.user_id nullable so Spatie roles can be created without a user owner
        DB::statement('ALTER TABLE roles MODIFY user_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        // Revert to NOT NULL if needed (may fail if NULLs exist)
        DB::statement('ALTER TABLE roles MODIFY user_id BIGINT UNSIGNED NOT NULL');
    }
};
