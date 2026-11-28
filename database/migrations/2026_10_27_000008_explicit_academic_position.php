<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};
return new class extends Migration {
    public function up(): void {
        Schema::table('users', fn (Blueprint $t) => $t->string('staff_position',10)->nullable());
        // One-time preservation of legacy dashboard assignments. Future checks use the explicit field.
        DB::table('users')->where('role_id',2)->orderBy('id')->chunkById(100,function($users){
            foreach($users as $user) DB::table('users')->where('id',$user->id)->update([
                'staff_position'=>str_contains(strtolower($user->name.' '.$user->email),'dean')?'dean':'pd',
            ]);
        });
    }
    public function down(): void { Schema::table('users',fn (Blueprint $t) => $t->dropColumn('staff_position')); }
};
