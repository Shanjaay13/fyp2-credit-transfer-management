<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('module_mapping_evidence', function (Blueprint $table) {
            $table->foreignId('study_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->text('outline')->nullable();
            $table->text('learning_outcomes')->nullable();
            $table->string('source_reference');
            $table->foreignId('updated_by')->constrained('users');
            $table->timestamps();
            $table->primary(['study_plan_id', 'module_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('module_mapping_evidence');
    }
};
