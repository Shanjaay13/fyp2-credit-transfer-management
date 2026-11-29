<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // Ensure the programme column exists and matches the type
            $table->string('programme')->change(); // in case it was previously nullable or a different type
            $table->foreign('programme')->references('id')->on('programmes')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['programme']);
        });
    }
};
