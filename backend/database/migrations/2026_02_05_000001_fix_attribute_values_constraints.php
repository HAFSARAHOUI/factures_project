<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('attribute_values')) {
            Schema::table('attribute_values', function (Blueprint $table) {
                // Make sure label is NOT nullable (it should be required)
                $table->string('label')->nullable(false)->change();
                // Make sure value is NOT nullable (it should be required)
                $table->string('value')->nullable(false)->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('attribute_values')) {
            Schema::table('attribute_values', function (Blueprint $table) {
                // Revert if needed
                $table->string('label')->nullable()->change();
                $table->string('value')->nullable()->change();
            });
        }
    }
};
