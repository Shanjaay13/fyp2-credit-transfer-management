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
        // 1. Roles table
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // Admin, Dean, Program Director, Student
            $table->timestamps();
        });

        // 2. Special Status table
        Schema::create('special_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // Credit Transfer (CT), International Student, Exchange Student, Direct Entry
            $table->timestamps();
        });

        // 3. Study Plans table
        Schema::create('study_plans', function (Blueprint $table) {
            $table->id();
            $table->string('track'); // e.g. "Intake A", "Intake B"
            $table->integer('year'); // e.g. 2026
            $table->string('program_code'); // e.g. "DIT", "BAI"
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // 4. Users table
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('student_id')->nullable()->unique(); // Alphanumeric Student ID (null for staff)
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->foreignId('role_id')->constrained('roles');
            $table->foreignId('special_status_id')->nullable()->constrained('special_statuses');
            $table->string('program_code')->nullable(); // e.g., "DIT", "BAI"
            $table->integer('current_semester')->nullable(); // Current active semester (e.g. 1, 2, 3...)
            $table->string('intake_semester')->nullable(); // e.g., "Jan 22", "May 25"
            $table->string('intake_type')->nullable()->default('Intake A'); // Intake A or Intake B
            $table->string('student_type')->nullable()->default('Normal'); // Normal, Credit Transfer, Exchange, International
            $table->string('credit_transfer_file')->nullable();
            $table->foreignId('study_plan_id')->nullable()->constrained('study_plans')->onDelete('set null');
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        // 5. MQA Classifications table
        Schema::create('mqa_classifications', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // Compulsory, Core, Discipline, Industry Training, Elective
            $table->integer('min_credits'); // Dynamic credit caps/thresholds (e.g., MPU Compulsory = 8 credits, Core = 30 credits, etc.)
            $table->timestamps();
        });

        // 6. Modules table
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->string('module_code')->unique(); // e.g. "BAI21143"
            $table->string('module_name');
            $table->integer('credit_hours');
            $table->foreignId('classification_id')->constrained('mqa_classifications');
            $table->foreignId('prerequisite_module_id')->nullable()->constrained('modules')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();
        });

        // 7. Study Plan Modules bridge table (Many-to-Many)
        Schema::create('study_plan_module', function (Blueprint $table) {
            $table->foreignId('study_plan_id')->constrained('study_plans')->onDelete('cascade');
            $table->foreignId('module_id')->constrained('modules')->onDelete('cascade');
            $table->integer('semester_no'); // Semester sequence distribution (e.g. Semester 1, 2, 3...)
            $table->primary(['study_plan_id', 'module_id']);
        });

        // 8. Academic Records table
        Schema::create('academic_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('module_id')->constrained('modules')->onDelete('cascade');
            $table->string('grade'); // e.g., "A+", "B", "F"
            $table->decimal('grade_points', 3, 2); // e.g., 4.00, 3.00, 0.00
            $table->string('completion_semester'); // e.g., "Jan 26"
            $table->boolean('is_latest_passing_attempt')->default(false); // Supporting grade override logic
            $table->timestamps();
            $table->softDeletes();
        });

        // 9. Password Reset Tokens table
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        // 10. Sessions table
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('academic_records');
        Schema::dropIfExists('study_plan_module');
        Schema::dropIfExists('modules');
        Schema::dropIfExists('mqa_classifications');
        Schema::dropIfExists('users');
        Schema::dropIfExists('study_plans');
        Schema::dropIfExists('special_statuses');
        Schema::dropIfExists('roles');
    }
};
