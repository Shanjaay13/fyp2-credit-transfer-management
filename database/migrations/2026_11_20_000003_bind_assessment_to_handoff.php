<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exemption_assessments', function (Blueprint $t) {
            $t->string('handoff_fingerprint', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('exemption_assessments', function (Blueprint $t) {
            $t->dropColumn('handoff_fingerprint');
        });
    }
};
