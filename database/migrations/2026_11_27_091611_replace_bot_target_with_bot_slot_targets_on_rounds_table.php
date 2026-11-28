<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A round now remembers how many bots bet in each betting time slot instead of one total.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('rounds', function (Blueprint $table) {
            $table->json('bot_slot_targets')->nullable()->after('dice');
            $table->dropColumn('bot_target');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rounds', function (Blueprint $table) {
            $table->unsignedSmallInteger('bot_target')->nullable()->after('dice');
            $table->dropColumn('bot_slot_targets');
        });
    }
};
