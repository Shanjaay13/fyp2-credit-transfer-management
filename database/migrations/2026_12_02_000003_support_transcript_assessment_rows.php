<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exemption_assessment_rows', function (Blueprint $table) {
            $table->unsignedBigInteger('module_id')->nullable()->change();
            $table->json('additional_sources')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('exemption_assessment_rows')->whereNull('module_id')->orWhereNotNull('additional_sources')->exists()) {
            throw new RuntimeException('Existing transcript or composite mappings require this migration.');
        }
        Schema::table('exemption_assessment_rows', function (Blueprint $table) {
            $table->unsignedBigInteger('module_id')->nullable(false)->change();
            $table->dropColumn('additional_sources');
        });
    }
};
