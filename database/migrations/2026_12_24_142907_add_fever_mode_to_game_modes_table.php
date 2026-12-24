<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fever mode starts switched off at priority 1, so it isn't overruled by another mode when the admin switches it on.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('game_modes')->where('mode', 'fever')->delete();
        DB::table('game_modes')->increment('priority');
        DB::table('game_modes')->insert([
            'mode' => 'fever',
            'is_enabled' => false,
            'priority' => 1,
            'settings' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $feverPriority = DB::table('game_modes')->where('mode', 'fever')->value('priority');

        if ($feverPriority !== null) {
            DB::table('game_modes')->where('mode', 'fever')->delete();
            DB::table('game_modes')->where('priority', '>', $feverPriority)->decrement('priority');
        }
    }
};
