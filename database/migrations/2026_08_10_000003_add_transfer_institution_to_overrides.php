<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('student_module_overrides', function (Blueprint $table) {
            $table->string('transfer_institution')->nullable()->default('Sunway University');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_module_overrides', function (Blueprint $table) {
            $table->dropColumn('transfer_institution');
        });
    }
};
