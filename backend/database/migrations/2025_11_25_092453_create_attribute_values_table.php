<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('attribute_values', function (Blueprint $table) {
            $table->id();

            $table->foreignId('attribute_id')->constrained()->onDelete('cascade');

            $table->string('label');              // ex: Rouge (label affiché)
            $table->string('value');              // ex: rouge (valeur interne)
            $table->string('slug')->nullable();   // ex: rouge
            $table->integer('sort_order')->default(0);

            $table->timestamps();

            $table->unique(['attribute_id', 'value']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('attribute_values');
    }
};