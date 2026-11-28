<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('academic_records', function (Blueprint $table) {
            $table->string('source_system')->default('legacy_unverified')->index();
            $table->text('source_reference')->nullable();
            $table->string('source_payload_hash', 64)->nullable();
            $table->timestamp('source_synced_at')->nullable();
        });
        Schema::create('plo_sync_runs', function (Blueprint $table) {
            $table->id();
            $table->string('status');
            $table->text('endpoint')->nullable();
            $table->integer('synced_students')->default(0);
            $table->integer('imported_records')->default(0);
            $table->text('message')->nullable();
            $table->timestamp('created_at');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('plo_sync_runs');
        Schema::table('academic_records', fn (Blueprint $table) => $table->dropColumn(['source_system','source_reference','source_payload_hash','source_synced_at']));
    }
};
