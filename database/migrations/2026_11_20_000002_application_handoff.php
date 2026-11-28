<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $t) {
            $t->json('application_checklist')->nullable();
            $t->foreignId('assigned_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('assigned_at')->nullable();
            $t->string('handoff_fingerprint', 64)->nullable();
        });
        Schema::table('exemption_assessments', function (Blueprint $t) {
            $t->string('form_reference', 100)->nullable();
            $t->string('study_from', 7)->nullable();
            $t->string('study_to', 7)->nullable();
            $t->string('prior_study_status', 30)->nullable();
            $t->string('source_cgpa', 30)->nullable();
            $t->string('template_version')->default('RU-ADM-FR-095-v1.0');
        });
        Schema::table('exemption_assessment_rows', fn (Blueprint $t) => $t->decimal('exempted_credits', 6, 2)->nullable());
    }

    public function down(): void
    {
        Schema::table('exemption_assessment_rows', fn (Blueprint $t) => $t->dropColumn('exempted_credits'));
        Schema::table('exemption_assessments', fn (Blueprint $t) => $t->dropColumn(['form_reference', 'study_from', 'study_to', 'prior_study_status', 'source_cgpa', 'template_version']));
        Schema::table('applications', function (Blueprint $t) {
            $t->dropConstrainedForeignId('assigned_by');
            $t->dropColumn(['application_checklist', 'assigned_at', 'handoff_fingerprint']);
        });
    }
};
