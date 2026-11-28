<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('credit_transfer_status')->nullable()->default(null)->after('credit_transfer_file');
            $table->foreignId('credit_transfer_reviewed_by')->nullable()->constrained('users')->onDelete('set null')->after('credit_transfer_status');
            $table->timestamp('credit_transfer_reviewed_at')->nullable()->after('credit_transfer_reviewed_by');
            $table->text('credit_transfer_remarks')->nullable()->after('credit_transfer_reviewed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['credit_transfer_reviewed_by']);
            $table->dropColumn([
                'credit_transfer_status',
                'credit_transfer_reviewed_by',
                'credit_transfer_reviewed_at',
                'credit_transfer_remarks',
            ]);
        });
    }
};
