<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('facture_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facture_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->nullable()->constrained()->onDelete('set null');
            $table->string('designation');
            $table->text('description')->nullable();
            
            // ADDED FIELDS FOR PDF GENERATION
            $table->string('reference')->nullable();
            $table->string('code_barre')->nullable();
            $table->decimal('price_ttc', 10, 2)->nullable();
            
            $table->decimal('quantity', 10, 2);
            $table->decimal('price_ht', 10, 2);
            $table->decimal('tva_rate', 5, 2);
            $table->decimal('discount', 5, 2)->default(0);
            $table->decimal('montant_ht', 10, 2);
            $table->decimal('montant_tva', 10, 2);
            $table->decimal('montant_ttc', 10, 2);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('facture_items');
    }
};