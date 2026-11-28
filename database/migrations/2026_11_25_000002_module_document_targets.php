<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('curriculum_imports', fn (Blueprint $t) => $t->foreignId('target_study_plan_id')->nullable()->constrained('study_plans'));
        Schema::table('study_plan_module', function (Blueprint $t) {
            $t->json('prerequisites')->nullable();
            $t->json('offered_terms')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('study_plan_module', fn (Blueprint $t) => $t->dropColumn(['prerequisites', 'offered_terms']));
        Schema::table('curriculum_imports', fn (Blueprint $t) => $t->dropConstrainedForeignId('target_study_plan_id'));
    }
};
