<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('clos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained();
            $table->integer('clo_number');
            $table->string('clo_desc');
            $table->timestamps();

            $table->unique(['module_id', 'clo_number']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('clos');
    }
};
