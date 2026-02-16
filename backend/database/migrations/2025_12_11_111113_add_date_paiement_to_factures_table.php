<?php
// database/migrations/XXXX_XX_XX_add_date_paiement_to_factures_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('factures', function (Blueprint $table) {
            // Vérifier si la colonne n'existe pas déjà
            if (!Schema::hasColumn('factures', 'date_paiement')) {
                $table->date('date_paiement')->nullable()->after('date_envoi');
            }
        });
    }

    public function down()
    {
        Schema::table('factures', function (Blueprint $table) {
            if (Schema::hasColumn('factures', 'date_paiement')) {
                $table->dropColumn('date_paiement');
            }
        });
    }
};