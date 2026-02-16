<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('factures', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('client_id')->constrained()->onDelete('cascade');
            $table->foreignId('devis_id')->nullable()->constrained()->onDelete('set null');
            $table->date('date_emission');
            $table->date('date_echeance')->nullable();
            $table->date('date_paiement')->nullable(); 
            $table->enum('statut', ['brouillon', 'envoyee', 'payee', 'en_retard', 'annulee'])->default('brouillon');
            $table->decimal('montant_ht', 10, 2)->default(0);
            $table->decimal('montant_tva', 10, 2)->default(0);
            $table->decimal('montant_ttc', 10, 2)->default(0);
            $table->decimal('montant_paye', 10, 2)->default(0);
            $table->decimal('montant_restant', 10, 2)->default(0);
            
            // ADDED FIELDS FOR PDF GENERATION
            $table->string('code_client')->nullable();
            $table->string('numero_bl')->nullable();
            $table->decimal('acompte', 10, 2)->default(0);
            $table->decimal('remise', 10, 2)->default(0);
            $table->string('montant_en_lettres')->nullable();
            $table->string('mode_paiement')->nullable();
            $table->string('type_operation')->nullable();
            $table->string('type_document')->nullable();
            $table->string('code_document')->nullable();
            $table->string('exoneration')->default('Non');
            $table->text('duplicate_reason')->nullable();
            
            $table->text('conditions')->nullable();
            $table->text('notes')->nullable();
            $table->text('mentions_legales')->nullable();
            $table->string('logo_url')->nullable();
            $table->timestamp('date_envoi')->nullable();
            $table->timestamps(); 
        });
    }

    public function down()
    {
        Schema::dropIfExists('factures');
    }
};