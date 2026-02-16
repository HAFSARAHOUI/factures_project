<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->enum('role', ['administrateur', 'utilisateur', 'comptable'])->default('utilisateur');
            $table->string('company_name')->nullable();
            $table->string('logo')->nullable();
            $table->string('ice')->nullable();
            $table->string('rc')->nullable();
            $table->string('if')->nullable();
            $table->string('patente')->nullable();
            $table->string('cnss')->nullable();
            $table->text('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('iban')->nullable();
            $table->string('tva_number')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('users');
    }
};
