<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['users','modules','study_plans','programs','intake_cohorts'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->string('data_origin')->default('local')->index());
        }
    }
    public function down(): void
    {
        foreach (['users','modules','study_plans','programs','intake_cohorts'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('data_origin'));
        }
    }
};
