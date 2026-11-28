<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_plan_review_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained();
            $table->foreignId('personal_study_plan_id')->constrained();
            $table->foreignId('created_by')->constrained('users');
            $table->string('module_code', 100);
            $table->text('note');
            $table->foreignId('resolved_by')->nullable()->constrained('users');
            $table->foreignId('resolution_plan_id')->nullable()->constrained('personal_study_plans');
            $table->text('resolution')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['application_id', 'resolved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_plan_review_notes');
    }
};
