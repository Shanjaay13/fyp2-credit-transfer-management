<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $t) {
            $t->string('source_institution')->nullable();
            $t->string('source_qualification')->nullable();
        });
        Schema::create('exemption_assessments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('application_id')->constrained()->restrictOnDelete();
            $t->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('study_plan_id')->constrained()->restrictOnDelete();
            $t->string('intake_track', 1);
            $t->string('status')->default('draft');
            $t->text('remarks')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('exemption_assessment_rows', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exemption_assessment_id')->constrained()->restrictOnDelete();
            $t->string('source_code', 100);
            $t->string('source_title');
            $t->decimal('source_credits', 6, 2);
            $t->string('source_grade', 30);
            $t->string('source_scale', 100);
            $t->foreignId('module_id')->constrained()->restrictOnDelete();
            $t->string('mapped_grade', 30);
            $t->string('decision', 20);
            $t->text('rationale');
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exemption_assessment_rows');
        Schema::dropIfExists('exemption_assessments');
        Schema::table('applications', fn (Blueprint $t) => $t->dropColumn(['source_institution', 'source_qualification']));
    }
};
