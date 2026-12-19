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
            $table->unsignedInteger('min_withdrawal')->default(200)->after('deposit_qr_path');
            $table->unsignedInteger('max_withdrawal')->default(50000)->after('min_withdrawal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('game_settings', function (Blueprint $table) {
            $table->dropColumn(['min_withdrawal', 'max_withdrawal']);
        });
    }
};
