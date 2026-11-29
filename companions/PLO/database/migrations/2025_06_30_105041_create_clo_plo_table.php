<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('clo_plo', function (Blueprint $table) {
            $table->foreignId('clo_id')->constrained()->onDelete('cascade');
            $table->foreignId('plo_id')->constrained()->onDelete('cascade');
            $table->primary(['clo_id', 'plo_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('clo_plo');
    }
};
