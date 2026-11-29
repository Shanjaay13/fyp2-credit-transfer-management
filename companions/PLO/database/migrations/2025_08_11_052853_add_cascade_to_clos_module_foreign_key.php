<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('clos', function (Blueprint $table) {
            // First drop the existing foreign key
            $table->dropForeign(['module_id']);

            // Recreate it with cascade on delete
            $table->foreign('module_id')
                ->references('id')
                ->on('modules')
                ->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::table('clos', function (Blueprint $table) {
            $table->dropForeign(['module_id']);

            // Recreate original foreign key without cascade
            $table->foreign('module_id')
                ->references('id')
                ->on('modules');
        });
    }
};
