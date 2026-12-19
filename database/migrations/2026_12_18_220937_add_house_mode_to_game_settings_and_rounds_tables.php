<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('game_settings', function (Blueprint $table) {
            $table->boolean('house_mode')->default(false)->after('max_withdrawal');
        });

        Schema::table('rounds', function (Blueprint $table) {
            $table->boolean('house_mode_result')->default(false)->after('admin_dice_set_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rounds', function (Blueprint $table) {
            $table->dropColumn('house_mode_result');
        });

        Schema::table('game_settings', function (Blueprint $table) {
            $table->dropColumn('house_mode');
        });
    }
};
