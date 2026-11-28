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
        // 1. Programs Table
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // e.g. "BAI", "DIT", "DCS"
            $table->string('name'); // e.g. "Bachelor of Artificial Intelligence", "Diploma in Information Technology"
            $table->string('level')->default('Diploma'); // e.g. "Diploma", "Bachelor Degree", "Master Degree"
            $table->string('department')->default('School of Computer Science');
            $table->integer('total_required_credits')->default(90);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Intake Cohorts Table
        Schema::create('intake_cohorts', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // e.g. "Sept-24", "Jan-25", "May-25"
            $table->string('name'); // e.g. "September 2024 Intake Cohort"
            $table->string('intake_month'); // e.g. "January", "May", "September"
            $table->integer('year'); // e.g. 2024, 2025, 2026
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('intake_cohorts');
        Schema::dropIfExists('programs');
    }
};
