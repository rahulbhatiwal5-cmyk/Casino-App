<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Result modes get their own table (on / off, priority, settings per mode) instead of the single
 * house_mode switch, and a round records which modes shaped its dice instead of a house mode flag.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('game_modes', function (Blueprint $table) {
            $table->id();
            $table->string('mode', 30)->unique();
            $table->boolean('is_enabled')->default(false);
            $table->unsignedSmallInteger('priority');
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        $houseModeWasOn = (bool) DB::table('game_settings')->orderBy('id')->value('house_mode');
        $now = now();

        DB::table('game_modes')->insert([
            ['mode' => 'new_player_win', 'is_enabled' => false, 'priority' => 1, 'settings' => json_encode(['winning_rounds' => 3]), 'created_at' => $now, 'updated_at' => $now],
            ['mode' => 'house', 'is_enabled' => $houseModeWasOn, 'priority' => 2, 'settings' => json_encode([]), 'created_at' => $now, 'updated_at' => $now],
            ['mode' => 'random', 'is_enabled' => false, 'priority' => 3, 'settings' => json_encode([]), 'created_at' => $now, 'updated_at' => $now],
        ]);

        Schema::table('rounds', function (Blueprint $table) {
            $table->json('result_modes')->nullable()->after('admin_dice_set_by');
        });

        DB::table('rounds')->where('house_mode_result', true)->update(['result_modes' => json_encode(['house'])]);

        Schema::table('rounds', function (Blueprint $table) {
            $table->dropColumn('house_mode_result');
        });

        Schema::table('game_settings', function (Blueprint $table) {
            $table->dropColumn('house_mode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('game_settings', function (Blueprint $table) {
            $table->boolean('house_mode')->default(false)->after('max_withdrawal');
        });

        Schema::table('rounds', function (Blueprint $table) {
            $table->boolean('house_mode_result')->default(false)->after('admin_dice_set_by');
        });

        DB::table('rounds')->where('result_modes', 'like', '%"house"%')->update(['house_mode_result' => true]);
        DB::table('game_settings')->update([
            'house_mode' => DB::table('game_modes')->where('mode', 'house')->value('is_enabled') ?? false,
        ]);

        Schema::table('rounds', function (Blueprint $table) {
            $table->dropColumn('result_modes');
        });

        Schema::dropIfExists('game_modes');
    }
};
