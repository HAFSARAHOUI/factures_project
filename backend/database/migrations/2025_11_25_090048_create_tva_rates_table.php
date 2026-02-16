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
        Schema::create('tva_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                  ->constrained()
                  ->onDelete('cascade')
                  ->comment('Owner of the TVA rate');
            
            $table->string('name', 50);
            $table->decimal('rate', 5, 2)
                  ->comment('Tax rate in percentage (e.g., 20.00 for 20%)');
            
            $table->boolean('is_default')
                  ->default(false)
                  ->comment('Indicates if this is the default tax rate for the user');
            
            $table->boolean('is_active')
                  ->default(true)
                  ->comment('Can be deactivated without deleting');
            
            $table->text('description')
                  ->nullable()
                  ->comment('Optional description or notes about the tax rate');
            
            $table->string('country_code', 2)
                  ->nullable()
                  ->comment('ISO country code if specific to a country (e.g., FR, DE)');
            
            $table->date('effective_from')
                  ->nullable()
                  ->comment('Date when this tax rate becomes effective');
            
            $table->date('effective_to')
                  ->nullable()
                  ->comment('Date when this tax rate expires');
            
            $table->timestamps();

            // Indexes for better query performance
            $table->index(['user_id', 'rate']);
            $table->index(['user_id', 'is_default']);
            $table->index(['user_id', 'is_active']);
            $table->index(['rate', 'is_active']);
            $table->index('country_code');
            $table->index('effective_from');
            $table->index('effective_to');
            
            // Unique constraints
            $table->unique(['user_id', 'name'], 'tva_rates_user_name_unique');
            
            // Optional: Add check constraints if using PostgreSQL
            // $table->check('rate >= 0 AND rate <= 100');
            // $table->check('effective_to IS NULL OR effective_to > effective_from');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('tva_rates');
    }
};