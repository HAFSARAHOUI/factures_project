<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('avoirs', function (Blueprint $table) {
            $table->string('type')->default('autre')->after('motif');
            $table->string('statut')->default('emis')->after('type');
        });
    }

    public function down()
    {
        Schema::table('avoirs', function (Blueprint $table) {
            $table->dropColumn(['type', 'statut']);
        });
    }
};