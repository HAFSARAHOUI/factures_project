<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('facture_items', function (Blueprint $table) {
            if (!Schema::hasColumn('facture_items', 'reference')) {
                $table->string('reference')->nullable()->after('product_id');
            }
            if (!Schema::hasColumn('facture_items', 'code_barre')) {
                $table->string('code_barre')->nullable()->after('reference');
            }
            if (!Schema::hasColumn('facture_items', 'price_ttc')) {
                $table->decimal('price_ttc', 10, 2)->nullable()->after('price_ht');
            }
        });
    }

    public function down()
    {
        Schema::table('facture_items', function (Blueprint $table) {
            $table->dropColumn(['reference', 'code_barre', 'price_ttc']);
        });
    }
};