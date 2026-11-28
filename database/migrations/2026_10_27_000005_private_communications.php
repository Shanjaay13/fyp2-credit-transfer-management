<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('system_notifications', function (Blueprint $table) {
            $table->string('priority', 10)->default('normal');
            $table->string('action_url')->nullable();
            $table->index(['user_id', 'read_at', 'priority', 'created_at'], 'notification_recipient_inbox');
        });
        DB::table('system_notifications')->whereIn('type', ['info_request','request_info','credit_transfer','rejection'])->update(['priority'=>'high']);
        // Legacy role-wide rows are retained, but are no longer delivered as private alerts.
        Schema::create('portal_messages', function (Blueprint $table) {
            $table->id();
            $table->uuid('thread_id')->index();
            $table->foreignId('sender_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->restrictOnDelete();
            $table->string('subject', 160);
            $table->text('body');
            $table->string('priority', 10)->default('normal');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['recipient_id','read_at','created_at'], 'message_recipient_inbox');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('portal_messages');
        Schema::table('system_notifications', function (Blueprint $table) {
            $table->dropIndex('notification_recipient_inbox');
            $table->dropColumn(['priority','action_url']);
        });
    }
};
