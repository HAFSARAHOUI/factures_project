<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            // Lié au produit et au user (multi-tenant comme le reste de ton app)
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            // Si tu gères plusieurs dépôts, tu peux décommenter et ajouter une table warehouses
            // $table->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();

            // Type de mouvement : entrée, sortie ou ajustement manuel
            $table->enum('type', ['in', 'out', 'adjustment']);

            // Quantité du mouvement (positive pour "in", négative ou positive selon ta logique pour "out/adjustment")
            $table->integer('quantity');

            // Stock avant / après le mouvement (pour audit précis)
            $table->integer('stock_before')->nullable();
            $table->integer('stock_after')->nullable();

            // Référence facultative vers la source du mouvement
            // ex: 'invoice', 'purchase_order', 'manual', 'inventory_adjustment'…
            $table->string('source_type')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();

            // Commentaire libre
            $table->text('note')->nullable();

            $table->timestamps();

            // Index pour les recherches fréquentes
            $table->index(['product_id', 'type', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down()
    
    {
        Schema::dropIfExists('stock_movements');
    }
};