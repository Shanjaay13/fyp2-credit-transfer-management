<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('assigned_programmes')->nullable();
            $table->string('staff_faculty')->nullable();
            $table->foreignId('delegated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->json('delegated_tasks')->nullable();
            $table->boolean('can_import_academic_data')->default(false);
            $table->boolean('can_publish_academic_data')->default(true);
        });
        Schema::table('programs', fn (Blueprint $table) => $table->json('planning_rules')->nullable());
        Schema::table('study_plans', function (Blueprint $table) {
            $table->string('admission_intake')->nullable()->index();
            $table->foreignId('updated_by')->nullable()->constrained('users');
        });
        Schema::table('personal_study_plans', function (Blueprint $table) {
            $table->timestamp('published_at')->nullable();
            $table->foreignId('curriculum_import_id')->nullable()->change();
        });
        DB::table('personal_study_plans')->where('status', 'approved')->whereNotNull('approved_at')
            ->whereIn('application_id', DB::table('applications')->where('status', 'enrolled')->whereNotNull('user_id')->select('id'))
            ->update(['published_at' => DB::raw('approved_at')]);

        Schema::create('intake_rotations', function (Blueprint $table) {
            $table->id();
            $table->string('reference_term', 7);
            $table->string('reference_group', 1);
            $table->foreignId('updated_by')->constrained('users');
            $table->timestamps();
        });
        Schema::create('case_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained();
            $table->foreignId('pic_id')->constrained('users');
            $table->foreignId('assigned_by')->constrained('users');
            $table->string('email_status')->default('pending');
            $table->timestamp('email_attempted_at')->nullable();
            $table->timestamps();
        });
        Schema::table('applications', function (Blueprint $table) {
            $table->timestamp('registered_at')->nullable();
            $table->foreignId('registration_plan_id')->nullable()->constrained('personal_study_plans');
            $table->foreignId('registration_document_id')->nullable()->constrained('application_documents');
        });
        DB::table('applications')->where('status', 'enrolled')->update(['registered_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        // Role assignments, published plans, and registration history are retained.
    }
};
