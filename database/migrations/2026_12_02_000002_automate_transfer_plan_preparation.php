<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', fn (Blueprint $table) => $table->json('automatic_plan_state')->nullable());
        Schema::table('exemption_assessments', fn (Blueprint $table) => $table->boolean('automatically_prepared')->default(false));
        Schema::table('personal_study_plans', fn (Blueprint $table) => $table->boolean('publish_on_activation')->default(false));
    }

    public function down(): void
    {
        Schema::table('personal_study_plans', fn (Blueprint $table) => $table->dropColumn('publish_on_activation'));
        Schema::table('exemption_assessments', fn (Blueprint $table) => $table->dropColumn('automatically_prepared'));
        Schema::table('applications', fn (Blueprint $table) => $table->dropColumn('automatic_plan_state'));
    }
};
