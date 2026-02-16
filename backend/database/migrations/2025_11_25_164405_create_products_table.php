<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();

            // Foreign keys
            $table->foreignId('user_id')
                  ->constrained()
                  ->onDelete('cascade')
                  ->comment('Owner of the product');
                  
            $table->foreignId('category_id')
                  ->nullable()
                  ->constrained('categories')
                  ->nullOnDelete()
                  ->comment('Product category');
                  
            $table->foreignId('brand_id')
                  ->nullable()
                  ->constrained('brands')
                  ->nullOnDelete()
                  ->comment('Product brand');
                  
            $table->foreignId('tva_rate_id')
                  ->nullable()
                  ->constrained('tva_rates')
                  ->nullOnDelete()
                  ->comment('Tax rate reference');

            // Basic information
            $table->string('name', 255);
            $table->string('slug')->unique()->comment('URL-friendly identifier');
            $table->string('sku', 100)->nullable()->comment('Stock Keeping Unit');
            $table->string('reference', 255)->nullable()->comment('Internal reference');
            $table->text('description')->nullable();
            $table->string('image')->nullable()->comment('Main product image');

            // Pricing
            $table->decimal('purchase_price_ht', 15, 2)
                  ->nullable()
                  ->comment('Purchase price without tax');
                  
            $table->decimal('price_ht', 15, 2)
                  ->comment('Selling price without tax');
                  
            $table->decimal('tva_rate', 5, 2)
                  ->default(20.00)
                  ->comment('Tax rate snapshot at product creation');
                  
            $table->decimal('price_ttc', 15, 2)
                  ->nullable()
                  ->comment('Calculated price with tax (cached for performance)');
                  
            $table->decimal('discount_rate', 5, 2)
                  ->nullable()
                  ->comment('Discount percentage');
                  
            $table->decimal('discount_amount', 15, 2)
                  ->nullable()
                  ->comment('Discount fixed amount');

            // Product details
            $table->string('unit', 50)->default('unité')->comment('Measurement unit');
            $table->enum('type', ['produit', 'service'])->default('produit');

            // Stock management
            $table->integer('stock')->default(0)->comment('Current stock quantity');
            $table->integer('min_stock')->default(0)->comment('Minimum stock alert threshold');
            $table->boolean('manage_stock')->default(false)->comment('Enable stock tracking');

            // Additional optional fields
            $table->string('barcode')->nullable()->unique()->comment('EAN/UPC barcode');
            $table->decimal('weight', 8, 2)->nullable()->comment('Weight in kg');
            $table->decimal('width', 8, 2)->nullable()->comment('Width in cm');
            $table->decimal('height', 8, 2)->nullable()->comment('Height in cm');
            $table->decimal('depth', 8, 2)->nullable()->comment('Depth in cm');
            $table->text('notes')->nullable()->comment('Internal notes');
            $table->json('attributes')->nullable()->comment('Additional product attributes');
            $table->json('images')->nullable()->comment('Additional product images array');

            // Status
            $table->boolean('is_active')->default(true);
            $table->unique(['user_id', 'sku'], 'products_user_sku_unique');

            // Timestamps - CRITICAL: This was missing!
            
            $table->timestamps();
            $table->softDeletes(); // Optional: if you want soft delete functionality
        });
    }

    /**
     * Reverse the migrations.
     *a
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('products');
    }
};