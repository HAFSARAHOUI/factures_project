<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('attributes', function (Blueprint $table) {
            $table->id();

            // Propriété du user (comme tes autres tables)
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            $table->string('name');                 // ex: Couleur
            $table->string('code');                 // ex: color
            $table->string('type')->default('select'); // select, text, number, color, etc.
            $table->boolean('is_filterable')->default(true);

            $table->timestamps();

            // Unique constraint per user
            $table->unique(['user_id', 'code']);
            $table->index(['user_id', 'is_filterable']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('attributes');
    }
};