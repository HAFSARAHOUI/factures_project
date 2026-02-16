<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->onDelete('cascade')
                ->comment('Owner of the category');

            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('categories')
                ->nullOnDelete()
                ->comment('For nested/hierarchical categories');

            $table->string('name');
            $table->string('slug')
                ->nullable()
                ->unique()
                ->comment('Optional URL-friendly identifier');

            $table->text('description')->nullable();
            $table->boolean('is_active')
                ->default(true)
                ->comment('Active/inactive category flag');

            $table->timestamps();
            $table->softDeletes(); // ADD THIS LINE for SoftDeletes

            // Indexes for better query performance
            $table->index(['user_id', 'is_active']);
            $table->index(['parent_id', 'is_active']);
            $table->index(['slug', 'is_active']);
            $table->index('created_at');
            $table->index('deleted_at'); // Optional: index for soft deletes
        });

        // Optional check constraint
        // DB::statement('ALTER TABLE categories
        //   ADD CONSTRAINT chk_categories_parent
        //   CHECK (id <> parent_id)');
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::dropIfExists('categories');
    }
};