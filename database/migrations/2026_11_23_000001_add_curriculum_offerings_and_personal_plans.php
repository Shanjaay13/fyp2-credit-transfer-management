<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curriculum_imports', function (Blueprint $t) {
            $t->id();
            $t->string('original_name');
            $t->string('path');
            $t->string('source_hash', 64);
            $t->json('extracted');
            $t->json('confirmed')->nullable();
            $t->string('status')->default('draft');
            $t->foreignId('created_by')->constrained('users');
            $t->foreignId('approved_by')->nullable()->constrained('users');
            $t->timestamp('approved_at')->nullable();
            $t->text('review_note')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::table('study_plans', function (Blueprint $t) {
            $t->foreignId('curriculum_import_id')->nullable()->constrained('curriculum_imports');
            $t->string('curriculum_track_key')->nullable();
        });
        Schema::table('exemption_assessments', function (Blueprint $t) {
            $t->string('intake_track', 30)->change();
            $t->foreignId('exemptions_approved_by')->nullable()->constrained('users');
            $t->timestamp('exemptions_approved_at')->nullable();
            $t->text('approval_note')->nullable();
        });
        Schema::create('personal_study_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('application_id')->constrained('applications');
            $t->foreignId('exemption_assessment_id')->constrained('exemption_assessments');
            $t->foreignId('curriculum_import_id')->constrained('curriculum_imports');
            $t->unsignedInteger('version');
            $t->string('input_hash', 64);
            $t->json('inputs');
            $t->json('proposal');
            $t->string('status')->default('draft');
            $t->foreignId('created_by')->constrained('users');
            $t->foreignId('approved_by')->nullable()->constrained('users');
            $t->timestamp('approved_at')->nullable();
            $t->text('review_note')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['application_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_study_plans');
        Schema::table('exemption_assessments', function (Blueprint $t) {
            $t->dropConstrainedForeignId('exemptions_approved_by');
            $t->dropColumn(['exemptions_approved_at', 'approval_note']);
        });
        Schema::table('study_plans', function (Blueprint $t) {
            $t->dropConstrainedForeignId('curriculum_import_id');
            $t->dropColumn('curriculum_track_key');
        });
        Schema::dropIfExists('curriculum_imports');
    }
};
