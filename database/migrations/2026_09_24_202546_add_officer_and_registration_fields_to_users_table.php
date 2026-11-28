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
            if (!Schema::hasColumn('users', 'payment_status')) {
                $table->string('payment_status')->default('paid')->after('student_type');
            }
            if (!Schema::hasColumn('users', 'registration_file')) {
                $table->string('registration_file')->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('users', 'registration_notes')) {
                $table->text('registration_notes')->nullable()->after('registration_file');
            }
        });

        // Ensure Administration Officer role exists
        if (\Illuminate\Support\Facades\Schema::hasTable('roles')) {
            \Illuminate\Support\Facades\DB::table('roles')->updateOrInsert(
                ['id' => 5],
                ['name' => 'Administration Officer', 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'payment_status')) {
                $table->dropColumn('payment_status');
            }
            if (Schema::hasColumn('users', 'registration_file')) {
                $table->dropColumn('registration_file');
            }
            if (Schema::hasColumn('users', 'registration_notes')) {
                $table->dropColumn('registration_notes');
            }
        });
    }
};
