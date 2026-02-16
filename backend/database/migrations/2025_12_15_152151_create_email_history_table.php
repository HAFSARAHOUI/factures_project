<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('email_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('paiements')->onDelete('cascade');
            $table->string('recipient');
            $table->string('to')->nullable();
            $table->string('cc')->nullable();
            $table->string('bcc')->nullable();
            $table->string('subject');
            $table->text('message')->nullable();
            $table->enum('status', ['sent', 'failed', 'pending', 'resent']);
            $table->text('error_message')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users');
            $table->timestamp('resent_at')->nullable();
            $table->foreignId('resent_by')->nullable()->constrained('users');
            $table->timestamps();
            
            $table->index(['payment_id', 'status']);
            $table->index('created_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('email_history');
    }
};