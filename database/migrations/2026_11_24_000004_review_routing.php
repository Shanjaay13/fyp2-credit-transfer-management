<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_requests', fn (Blueprint $t) => $t->foreignId('reviewer_id')->nullable()->constrained('users'));
        Schema::table('academic_records', fn (Blueprint $t) => $t->unique(['credit_award_id', 'student_id', 'module_id'], 'award_module_once'));
    }

    public function down(): void
    {
        Schema::table('academic_records', fn (Blueprint $t) => $t->dropUnique('award_module_once'));
        Schema::table('academic_requests', fn (Blueprint $t) => $t->dropConstrainedForeignId('reviewer_id'));
    }
};
