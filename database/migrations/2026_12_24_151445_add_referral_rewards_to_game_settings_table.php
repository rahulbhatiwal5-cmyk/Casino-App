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
            $table->unsignedInteger('referral_signup_bonus')->default(10)->after('wagering_percent');
            $table->unsignedSmallInteger('referral_deposit_percent')->default(20)->after('referral_signup_bonus');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('game_settings', function (Blueprint $table) {
            $table->dropColumn(['referral_signup_bonus', 'referral_deposit_percent']);
        });
    }
};
