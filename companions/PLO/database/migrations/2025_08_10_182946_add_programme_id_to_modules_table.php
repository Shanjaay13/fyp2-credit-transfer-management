<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $defaultProgrammeId = 'DIT'; // Change this if needed
        $defaultProgrammeName = 'Diploma in Information Technology';

        // 1️⃣ Add column only if it doesn't exist
        if (!Schema::hasColumn('modules', 'programme_id')) {
            Schema::table('modules', function (Blueprint $table) {
                $table->string('programme_id')->nullable()->after('lect_id');
            });
        }

        // 2️⃣ Ensure default programme exists
        $exists = DB::table('programmes')->where('id', $defaultProgrammeId)->exists();
        if (!$exists) {
            DB::table('programmes')->insert([
                'id' => $defaultProgrammeId,
                'full_name' => $defaultProgrammeName,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 3️⃣ Assign default programme to existing modules
        DB::table('modules')
            ->whereNull('programme_id')
            ->orWhereNotIn('programme_id', DB::table('programmes')->pluck('id'))
            ->update(['programme_id' => $defaultProgrammeId]);

        // 4️⃣ Add FK if not already added
        $foreignKeys = DB::select("SHOW CREATE TABLE modules");
        $hasForeignKey = str_contains(json_encode($foreignKeys), 'programme_id');

        if (!$hasForeignKey) {
            Schema::table('modules', function (Blueprint $table) {
                $table->string('programme_id')->nullable(false)->change();
                $table->foreign('programme_id')
                    ->references('id')
                    ->on('programmes')
                    ->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::table('modules', function (Blueprint $table) {
            if (Schema::hasColumn('modules', 'programme_id')) {
                $table->dropForeign(['programme_id']);
                $table->dropColumn('programme_id');
            }
        });
    }
};
