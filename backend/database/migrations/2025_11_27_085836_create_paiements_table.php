<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            
            // Reference to invoice (optional)
            $table->foreignId('facture_id')->nullable()->constrained('factures')->onDelete('set null');
            
            // Client information (can be linked to client table or stored directly)
            $table->unsignedBigInteger('client_id')->nullable();
            $table->string('client_name')->nullable();
            $table->string('client_email')->nullable();
            $table->string('facture_numero')->nullable(); // Invoice number for reference
            
            // Payment core information
            $table->date('date_paiement');
            $table->decimal('montant', 10, 2);
            $table->enum('methode', ['especes', 'virement', 'cheque', 'carte', 'paypal', 'autre'])->default('virement');
            $table->string('reference')->unique()->nullable(); // Payment reference/ID
            $table->text('notes')->nullable();
            
            // Payment status
            $table->enum('statut', ['confirme', 'pending', 'failed', 'cancelled'])->default('confirme');
            
            // Payment method specific data (JSON format for flexibility)
            $table->json('carte_details')->nullable();
            $table->json('cheque_details')->nullable();
            $table->json('virement_details')->nullable();
            
            // Timestamps
            $table->timestamps();
            
            // Foreign keys
            if (Schema::hasTable('clients')) {
                $table->foreign('client_id')->references('id')->on('clients')->onDelete('set null');
            }
            
            // Indexes
            $table->index('facture_id');
            $table->index('client_id');
            $table->index(['date_paiement', 'statut']);
            $table->index('methode');
        });
    }

    public function down()
    {
        Schema::dropIfExists('paiements');
    }
};