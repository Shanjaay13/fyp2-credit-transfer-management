<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // Remove old string sem_intake column
            $table->dropColumn('sem_intake');

            // Add new foreign key column
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['semester_id']);
            $table->dropColumn('semester_id');
            $table->string('sem_intake')->nullable();
        });
    }
};
