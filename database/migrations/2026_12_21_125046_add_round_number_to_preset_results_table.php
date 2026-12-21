<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A preset can be pinned to one round number instead of waiting in the queue.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('preset_results', function (Blueprint $table) {
            $table->unsignedBigInteger('round_number')->nullable()->unique()->after('position');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('preset_results', function (Blueprint $table) {
            $table->dropUnique(['round_number']);
            $table->dropColumn('round_number');
        });
    }
};
