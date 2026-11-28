<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_policies', function (Blueprint $t) {
            $t->id();
            $t->string('program_code');
            $t->string('cohort')->nullable();
            $t->unsignedInteger('version');
            $t->string('authority_reference');
            $t->json('rules');
            $t->foreignId('approved_by')->constrained('users');
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['program_code', 'cohort', 'version']);
        });
        Schema::table('exemption_assessments', function (Blueprint $t) {
            $t->foreignId('credit_policy_id')->nullable()->constrained('credit_policies');
            $t->json('policy_snapshot')->nullable();
            $t->json('eligibility_checks')->nullable();
        });
        Schema::create('credit_awards', function (Blueprint $t) {
            $t->id();
            $t->foreignId('application_id')->constrained('applications');
            $t->foreignId('exemption_assessment_id')->constrained();
            $t->foreignId('student_id')->nullable()->constrained('users');
            $t->string('status')->default('approved');
            $t->json('items');
            $t->json('policy_snapshot');
            $t->string('input_hash', 64);
            $t->text('decision_note');
            $t->foreignId('approved_by')->constrained('users');
            $t->timestamp('revoked_at')->nullable();
            $t->text('revocation_note')->nullable();
            $t->timestamps();
            $t->unique('exemption_assessment_id');
        });
        Schema::table('academic_records', function (Blueprint $t) {
            $t->foreignId('credit_award_id')->nullable()->constrained('credit_awards');
        });
        Schema::create('academic_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('application_id')->constrained('applications');
            $t->foreignId('created_by')->constrained('users');
            $t->string('kind');
            $t->string('status')->default('open');
            $t->text('reason');
            $t->string('evidence_path')->nullable();
            $t->foreignId('resolved_by')->nullable()->constrained('users');
            $t->text('outcome')->nullable();
            $t->timestamps();
        });
        Schema::create('credit_import_drafts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('created_by')->constrained('users');
            $t->string('original_name');
            $t->string('path');
            $t->json('rows');
            $t->timestamps();
        });
        Schema::create('credit_precedents', function (Blueprint $t) {
            $t->id();
            $t->string('program_code');
            $t->string('institution');
            $t->string('source_title');
            $t->foreignId('module_id')->constrained('modules');
            $t->date('expires_on');
            $t->text('rationale');
            $t->foreignId('assessment_id')->constrained('exemption_assessments');
            $t->foreignId('approved_by')->constrained('users');
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_precedents');
        Schema::dropIfExists('credit_import_drafts');
        Schema::dropIfExists('academic_requests');
        Schema::table('academic_records', fn (Blueprint $t) => $t->dropConstrainedForeignId('credit_award_id'));
        Schema::dropIfExists('credit_awards');
        Schema::table('exemption_assessments', function (Blueprint $t) {
            $t->dropConstrainedForeignId('credit_policy_id');
            $t->dropColumn(['policy_snapshot', 'eligibility_checks']);
        });
        Schema::dropIfExists('credit_policies');
    }
};
