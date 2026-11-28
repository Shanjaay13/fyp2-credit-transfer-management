<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_plan_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users');
            $table->foreignId('reviewer_id')->constrained('users');
            $table->foreignId('study_plan_id')->constrained();
            $table->foreignId('personal_study_plan_id')->nullable()->constrained();
            $table->foreignId('module_id')->constrained();
            $table->string('program_code');
            $table->string('original_term', 7)->nullable();
            $table->string('requested_term', 7);
            $table->text('reason');
            $table->string('status')->default('pending');
            $table->text('decision_note')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->string('email_status')->default('pending');
            $table->timestamp('email_attempted_at')->nullable();
            $table->timestamps();
            $table->index(['student_id', 'status']);
            $table->index(['reviewer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_plan_change_requests');
    }
};
