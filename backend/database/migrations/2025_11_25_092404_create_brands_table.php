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
    Schema::create('brands', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        
        $table->string('name');
        $table->string('fournisseur')->nullable()->comment('Nom du fournisseur associé'); // <--- Added column
        $table->string('slug')->unique();
        
        $table->text('description')->nullable();
        $table->string('logo')->nullable();
        $table->string('website')->nullable();
        
        $table->string('contact_email')->nullable();
        $table->string('contact_phone')->nullable();
        $table->string('country')->nullable();
        
        $table->integer('sort_order')->default(0);
        $table->boolean('is_active')->default(true);
        
        $table->softDeletes();
        $table->timestamps();

        $table->unique(['user_id', 'name'], 'brands_user_name_unique');
    });
}

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('brands');
    }
};