<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The admin can pick a round's dice by hand before they are rolled. Such rounds are shown to
 * players as "result set by admin".
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('rounds', function (Blueprint $table) {
            $table->json('admin_dice')->nullable()->after('dice');
            $table->foreignId('admin_dice_set_by')->nullable()->after('admin_dice')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rounds', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admin_dice_set_by');
            $table->dropColumn('admin_dice');
        });
    }
};
