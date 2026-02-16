<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('raison_sociale');
            $table->string('adresse')->nullable();
            $table->string('telephone')->nullable();
            $table->string('website')->nullable();
            $table->string('logo')->nullable();
            $table->string('ice')->nullable();
            $table->string('rc')->nullable();
            $table->string('if')->nullable();
            $table->string('ville')->nullable();
            $table->string('pays')->default('Maroc');
            $table->string('code_postal')->nullable();
            $table->string('email')->nullable();
            $table->string('capital')->nullable();
            $table->string('banque')->nullable();
            $table->string('rib')->nullable();
            $table->string('swift')->nullable();
            $table->text('mentions_legales')->nullable();
            $table->text('conditions_generales')->nullable();
            $table->timestamps();
            
            // Index for user_id
            $table->index('user_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('companies');
    }
};