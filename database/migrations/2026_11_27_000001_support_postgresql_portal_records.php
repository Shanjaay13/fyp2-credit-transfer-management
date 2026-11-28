<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        // Historic import and demonstration references are strings as well as UUIDs.
        DB::statement('ALTER TABLE applications ALTER COLUMN reference TYPE varchar(255)');

        // The portal vocabulary seeds these IDs explicitly on a clean install.
        foreach (['roles' => 6, 'special_statuses' => 4] as $table => $reserved) {
            DB::statement('LOCK TABLE '.$table.' IN SHARE ROW EXCLUSIVE MODE');
            $sequence = DB::scalar("SELECT pg_get_serial_sequence(?, 'id')", [$table]);
            $next = max($reserved + 1, (int) DB::table($table)->max('id') + 1, (int) DB::scalar('SELECT last_value FROM '.$sequence) + 1);
            DB::statement('ALTER SEQUENCE '.$sequence.' START WITH '.($reserved + 1).' RESTART WITH '.$next);
        }
    }

    public function down(): void
    {
        // Retain support for existing non-UUID references on rollback.
    }
};
