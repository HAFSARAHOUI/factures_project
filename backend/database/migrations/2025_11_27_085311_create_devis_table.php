<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('devis', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('client_id')->constrained()->onDelete('cascade');
            $table->date('date_emission');
            $table->date('date_expiration')->nullable();
            $table->enum('statut', ['brouillon', 'envoye', 'valide', 'refuse'])->default('brouillon'); 
            $table->decimal('montant_ht', 10, 2)->default(0);
            $table->decimal('montant_tva', 10, 2)->default(0);
            $table->decimal('montant_ttc', 10, 2)->default(0);
            $table->text('conditions')->nullable();
            $table->text('notes')->nullable();
            
            $table->longText('signature')->nullable();
            $table->timestamps();
        });
    }

    public function down()
   
        {
        Schema::table('devis', function (Blueprint $table) {
            $table->string('signature')->nullable();
        });
    }
    
};