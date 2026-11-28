<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->text('mfa_secret')->nullable();
            $t->timestamp('mfa_confirmed_at')->nullable();
            $t->text('mfa_recovery_codes')->nullable();
            $t->bigInteger('mfa_last_step')->nullable();
            $t->string('sso_subject')->nullable()->unique();
        });
        Schema::table('study_plans', function (Blueprint $t) {
            $t->string('publication_status')->default('draft');
        });
        Schema::create('plan_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('study_plan_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('version');
            $t->string('status')->default('draft');
            $t->json('snapshot');
            $t->text('notes');
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
            $t->unique(['study_plan_id', 'version']);
        });
        Schema::create('applications', function (Blueprint $t) {
            $t->id();
            $t->uuid('reference')->unique();
            $t->string('name');
            $t->string('email');
            $t->string('student_id')->nullable();
            $t->string('program_code');
            $t->string('intake');
            $t->string('intake_type');
            $t->string('student_type');
            $t->string('status')->default('submitted');
            $t->foreignId('user_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $t->foreignId('assigned_pic_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('plan_revision_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->string('payment_reference')->nullable()->unique();
            $t->foreignId('payment_verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('payment_verified_at')->nullable();
            $t->date('deadline')->nullable();
            $t->text('requirements')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('application_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('application_id')->constrained()->restrictOnDelete();
            $t->string('kind');
            $t->string('path');
            $t->string('original_name');
            $t->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('verified_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('follow_up_tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lecturer_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $t->string('title');
            $t->text('details')->nullable();
            $t->date('due_date');
            $t->boolean('student_visible')->default(false);
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
            $t->index(['lecturer_id', 'completed_at', 'due_date']);
        });
        Schema::create('operational_checks', function (Blueprint $t) {
            $t->id();
            $t->string('kind')->index();
            $t->string('status');
            $t->json('details');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['operational_checks', 'follow_up_tasks', 'application_documents', 'applications', 'plan_revisions'] as $table) {
            Schema::dropIfExists($table);
        }Schema::table('study_plans', fn (Blueprint $t) => $t->dropColumn('publication_status'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['mfa_secret', 'mfa_confirmed_at', 'mfa_recovery_codes', 'mfa_last_step', 'sso_subject']));
    }
};
