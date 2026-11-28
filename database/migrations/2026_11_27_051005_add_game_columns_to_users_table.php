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
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('balance')->default(0)->after('password');
            $table->boolean('is_bot')->default(false)->after('balance');
            $table->boolean('is_active')->default(true)->after('is_bot');
            $table->boolean('is_admin')->default(false)->after('is_active');

            $table->index(['is_bot', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['is_bot', 'is_active']);
            $table->dropColumn(['balance', 'is_bot', 'is_active', 'is_admin']);
        });
    }
};
