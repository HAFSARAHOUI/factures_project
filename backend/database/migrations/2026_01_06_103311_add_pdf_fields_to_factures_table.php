<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('factures', function (Blueprint $table) {
            // Check if columns don't exist before adding
            if (!Schema::hasColumn('factures', 'date_paiement')) {
                $table->date('date_paiement')->nullable()->after('date_echeance');
            }
            if (!Schema::hasColumn('factures', 'code_client')) {
                $table->string('code_client')->nullable()->after('client_id');
            }
            if (!Schema::hasColumn('factures', 'numero_bl')) {
                $table->string('numero_bl')->nullable()->after('numero');
            }
            if (!Schema::hasColumn('factures', 'acompte')) {
                $table->decimal('acompte', 10, 2)->default(0)->after('montant_restant');
            }
            if (!Schema::hasColumn('factures', 'remise')) {
                $table->decimal('remise', 10, 2)->default(0)->after('acompte');
            }
            if (!Schema::hasColumn('factures', 'montant_en_lettres')) {
                $table->string('montant_en_lettres')->nullable()->after('montant_ttc');
            }
            if (!Schema::hasColumn('factures', 'mode_paiement')) {
                $table->string('mode_paiement')->nullable()->after('statut');
            }
            if (!Schema::hasColumn('factures', 'type_operation')) {
                $table->string('type_operation')->nullable()->after('mode_paiement');
            }
            if (!Schema::hasColumn('factures', 'type_document')) {
                $table->string('type_document')->nullable()->after('type_operation');
            }
            if (!Schema::hasColumn('factures', 'code_document')) {
                $table->string('code_document')->nullable()->after('type_document');
            }
            if (!Schema::hasColumn('factures', 'exoneration')) {
                $table->string('exoneration')->default('Non')->after('code_document');
            }
            if (!Schema::hasColumn('factures', 'duplicate_reason')) {
                $table->text('duplicate_reason')->nullable()->after('exoneration');
            }
        });
    }

    public function down()
    {
        Schema::table('factures', function (Blueprint $table) {
            $table->dropColumn([
                'date_paiement', 'code_client', 'numero_bl', 'acompte', 'remise',
                'montant_en_lettres', 'mode_paiement', 'type_operation',
                'type_document', 'code_document', 'exoneration', 'duplicate_reason'
            ]);
        });
    }
};