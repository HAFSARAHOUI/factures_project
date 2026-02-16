<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            
            
            $table->string('raison_sociale')->nullable();
            $table->string('nom')->nullable();
            
            $table->string('ice')->nullable();
            $table->string('registre_commerce')->nullable();
            $table->string('identifiant_fiscal')->nullable();
            $table->string('patente')->nullable();
            $table->string('cnss')->nullable();
            $table->text('address')->nullable();
            $table->string('ville')->nullable();
            $table->string('code_postal')->nullable(); 
            $table->string('pays')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('type_client')->nullable();
            $table->string('secteur_activite')->nullable();
            $table->string('site_web')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('clients');
    }
};