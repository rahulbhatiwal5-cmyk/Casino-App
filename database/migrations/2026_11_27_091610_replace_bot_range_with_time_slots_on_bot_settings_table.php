<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One "bots per round" range becomes a min/max per betting time slot, and the admin can now
 * weight which symbols bots favour. Existing settings rows get the new defaults.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bot_settings', function (Blueprint $table) {
            $table->json('bots_per_time_slot')->nullable()->after('is_enabled');
            $table->json('symbol_weights')->nullable()->after('max_bets_per_bot');
        });

        DB::table('bot_settings')->update([
            'bots_per_time_slot' => json_encode([
                ['min' => 2, 'max' => 5],
                ['min' => 5, 'max' => 10],
                ['min' => 5, 'max' => 10],
                ['min' => 10, 'max' => 15],
                ['min' => 10, 'max' => 20],
            ]),
            'symbol_weights' => json_encode(['chidi' => 10, 'taj' => 10, 'lal-paan' => 10, 'hukum' => 10, 'flag' => 10, 'eent' => 10]),
        ]);

        Schema::table('bot_settings', function (Blueprint $table) {
            $table->dropColumn(['min_bots_per_round', 'max_bots_per_round']);
        });
    }

    /**
     * Reverse the migrations. Rows go back to the old 20–60 bots default.
     */
    public function down(): void
    {
        Schema::table('bot_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('min_bots_per_round')->default(20)->after('is_enabled');
            $table->unsignedSmallInteger('max_bots_per_round')->default(60)->after('min_bots_per_round');
            $table->dropColumn(['bots_per_time_slot', 'symbol_weights']);
        });
    }
};
