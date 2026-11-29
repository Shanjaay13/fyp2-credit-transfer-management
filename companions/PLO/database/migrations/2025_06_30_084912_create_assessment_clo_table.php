<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('assessment_clo', function (Blueprint $table) {
            $table->foreignId('assessment_id')->constrained()->onDelete('cascade');
            $table->foreignId('clo_id')->constrained()->onDelete('cascade');
            $table->primary(['assessment_id', 'clo_id']);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('assessment_clo');
    }
};