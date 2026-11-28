<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_requests', fn (Blueprint $t) => $t->unsignedInteger('baseline_version')->default(0));
        Schema::table('credit_precedents', fn (Blueprint $t) => $t->foreignId('study_plan_id')->nullable()->constrained('study_plans'));
    }

    public function down(): void
    {
        Schema::table('credit_precedents', fn (Blueprint $t) => $t->dropConstrainedForeignId('study_plan_id'));
        Schema::table('academic_requests', fn (Blueprint $t) => $t->dropColumn('baseline_version'));
    }
};
