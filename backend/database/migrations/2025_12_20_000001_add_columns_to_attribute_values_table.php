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
            if (!Schema::hasColumn('attribute_values', 'label')) {
                Schema::table('attribute_values', function (Blueprint $table) {
                    $table->string('label')->nullable()->after('attribute_id');
                });
            }
            
            if (!Schema::hasColumn('attribute_values', 'sort_order')) {
                Schema::table('attribute_values', function (Blueprint $table) {
                    $table->integer('sort_order')->default(0)->after('slug');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('attribute_values')) {
            Schema::table('attribute_values', function (Blueprint $table) {
                if (Schema::hasColumn('attribute_values', 'label')) {
                    $table->dropColumn('label');
                }
                if (Schema::hasColumn('attribute_values', 'sort_order')) {
                    $table->dropColumn('sort_order');
                }
            });
        }
    }
};
