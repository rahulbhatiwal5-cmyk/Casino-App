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
        Schema::create('bot_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(true);
            $table->unsignedSmallInteger('min_bots_per_round')->default(20);
            $table->unsignedSmallInteger('max_bots_per_round')->default(60);
            $table->unsignedInteger('min_bet_amount')->default(10);
            $table->unsignedInteger('max_bet_amount')->default(500);
            $table->unsignedTinyInteger('max_bets_per_bot')->default(2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bot_settings');
    }
};
