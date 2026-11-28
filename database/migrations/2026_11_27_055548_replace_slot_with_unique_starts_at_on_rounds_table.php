<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rounds used to be tied to fixed 60 second clock slots. Now the admin can pick the round timer,
 * so each round simply starts when the previous one ends and starts_at identifies it.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('rounds', function (Blueprint $table) {
            $table->dropUnique(['slot']);
            $table->dropColumn('slot');
            $table->unique('starts_at');
        });
    }

    /**
     * Reverse the migrations. Old rows get no slot back, so the column returns nullable.
     */
    public function down(): void
    {
        Schema::table('rounds', function (Blueprint $table) {
            $table->dropUnique(['starts_at']);
            $table->unsignedBigInteger('slot')->nullable()->unique()->after('id');
        });
    }
};
