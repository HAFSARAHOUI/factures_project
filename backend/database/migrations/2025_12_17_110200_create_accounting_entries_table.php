<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('accounting_entries', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('journal_code', 10)->default('VE'); // VE: Ventes, AC: Achats, BA: Banque
            $table->string('account_number', 20); // Ex: "411000" pour clients, "512000" pour banque
            $table->string('label'); // Libellé de l'écriture
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->string('lettrage', 20)->nullable(); // Lettrage pour rapprochement
            $table->string('document_type', 50)->nullable(); // facture, paiement, avoir, etc.
            $table->string('document_number', 100)->nullable(); // Numéro du document source
            $table->foreignId('document_id')->nullable(); // ID du document source (flexible)
            $table->string('document_table', 50)->nullable(); // Table source (factures, paiements, etc.)
            $table->foreignId('client_id')->nullable()->constrained('clients')->onDelete('set null');
            $table->foreignId('facture_id')->nullable()->constrained('factures')->onDelete('set null');
            $table->foreignId('devis_id')->nullable()->constrained('devis')->onDelete('set null');
            $table->foreignId('paiement_id')->nullable()->constrained('paiements')->onDelete('set null');
            $table->foreignId('avoir_id')->nullable()->constrained('avoirs')->onDelete('set null');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->boolean('is_validated')->default(false);
            $table->date('validation_date')->nullable();
            $table->boolean('is_balanced')->default(false); // Pour vérifier si débit = crédit
            $table->text('notes')->nullable();
            $table->timestamps();
            
            // Index pour les recherches
            $table->index(['date', 'journal_code']);
            $table->index('account_number');
            $table->index('document_number');
            $table->index('lettrage');
            $table->index('client_id');
            $table->index('facture_id');
            $table->index('is_validated');
            $table->index('is_balanced');
        });
    }

    public function down()
    {
        Schema::dropIfExists('accounting_entries');
    }
};