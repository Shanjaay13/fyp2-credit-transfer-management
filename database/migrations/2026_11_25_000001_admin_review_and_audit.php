<?php

use App\Services\AdminAuditTrail;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $t) {
            $t->foreignId('reviewed_by')->nullable()->constrained('users');
            $t->timestamp('reviewed_at')->nullable();
            $t->text('review_remark')->nullable();
        });
        Schema::table('audit_logs', function (Blueprint $t) {
            $t->string('event_group')->nullable()->index();
            $t->boolean('is_important')->default(true)->index();
            $t->foreignId('subject_user_id')->nullable()->constrained('users');
            $t->foreignId('application_id')->nullable()->constrained('applications');
        });
        app(AdminAuditTrail::class)->backfill();
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $t) {
            $t->dropIndex(['event_group']);
            $t->dropIndex(['is_important']);
        });
        Schema::table('audit_logs', function (Blueprint $t) {
            $t->dropConstrainedForeignId('application_id');
            $t->dropConstrainedForeignId('subject_user_id');
            $t->dropColumn(['event_group', 'is_important']);
        });
        Schema::table('applications', function (Blueprint $t) {
            $t->dropConstrainedForeignId('reviewed_by');
            $t->dropColumn(['reviewed_at', 'review_remark']);
        });
    }
};
