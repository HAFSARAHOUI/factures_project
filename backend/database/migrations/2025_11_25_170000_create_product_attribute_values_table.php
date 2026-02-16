<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('product_attribute_values', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->foreignId('attribute_value_id')->constrained()->onDelete('cascade');

            // Optionnel : impact sur le prix / le stock
            $table->decimal('price_impact', 15, 2)->nullable(); // + ou - sur le prix
            $table->integer('stock_impact')->nullable();        // + ou - sur le stock

            $table->timestamps();

            $table->unique(['product_id', 'attribute_value_id']);

            $table->index(['product_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('product_attribute_values');
    }
};