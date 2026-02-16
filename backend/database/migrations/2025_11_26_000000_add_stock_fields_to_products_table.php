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
        Schema::table('products', function (Blueprint $table) {
            // Add missing stock management fields
            if (!Schema::hasColumn('products', 'max_stock')) {
                $table->integer('max_stock')
                    ->default(0)
                    ->after('min_stock')
                    ->comment('Maximum stock threshold');
            }
            
            if (!Schema::hasColumn('products', 'reorder_point')) {
                $table->integer('reorder_point')
                    ->default(0)
                    ->after('max_stock')
                    ->comment('Stock level that triggers reorder');
            }
            
            if (!Schema::hasColumn('products', 'reserved')) {
                $table->integer('reserved')
                    ->default(0)
                    ->after('stock')
                    ->comment('Reserved quantity for orders');
            }
            
            if (!Schema::hasColumn('products', 'location')) {
                $table->string('location')
                    ->nullable()
                    ->after('reorder_point')
                    ->comment('Physical storage location');
            }
            
            if (!Schema::hasColumn('products', 'stock_notes')) {
                $table->text('stock_notes')
                    ->nullable()
                    ->after('location')
                    ->comment('Stock management notes');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumnIfExists('max_stock');
            $table->dropColumnIfExists('reorder_point');
            $table->dropColumnIfExists('reserved');
            $table->dropColumnIfExists('location');
            $table->dropColumnIfExists('stock_notes');
        });
    }
};
