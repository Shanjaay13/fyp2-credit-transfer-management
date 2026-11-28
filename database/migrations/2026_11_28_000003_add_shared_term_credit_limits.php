<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('term_credit_limits', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('default_limit')->nullable();
            $table->json('type_limits');
        });

        DB::table('term_credit_limits')->insert(['id' => 1, 'type_limits' => '[]']);
    }

    public function down(): void
    {
        Schema::dropIfExists('term_credit_limits');
    }
};
