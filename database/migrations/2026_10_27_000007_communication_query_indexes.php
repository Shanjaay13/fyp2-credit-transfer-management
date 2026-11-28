<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('portal_messages', fn (Blueprint $t) => $t->index(['sender_id','created_at'],'message_sender_history'));
        Schema::table('audit_logs', fn (Blueprint $t) => $t->index(['user_id','created_at'],'audit_actor_history'));
    }
    public function down(): void {
        Schema::table('portal_messages', fn (Blueprint $t) => $t->dropIndex('message_sender_history'));
        Schema::table('audit_logs', fn (Blueprint $t) => $t->dropIndex('audit_actor_history'));
    }
};
