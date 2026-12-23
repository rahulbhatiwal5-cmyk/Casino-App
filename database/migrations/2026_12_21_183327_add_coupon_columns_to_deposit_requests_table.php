<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The coupon code and bonus are copied onto the request, so the player gets what was promised
     * even if the admin changes or deletes the coupon before approving.
     */
    public function up(): void
    {
        Schema::table('deposit_requests', function (Blueprint $table) {
            $table->foreignId('coupon_id')->nullable()->after('utr')->constrained()->nullOnDelete();
            $table->string('coupon_code', 20)->nullable()->after('coupon_id');
            $table->unsignedBigInteger('bonus_amount')->default(0)->after('coupon_code');
            $table->timestamp('player_notified_at')->nullable()->after('reviewed_at');
        });

        /* Requests approved before this change must not pop up a "money added" message now. */
        DB::table('deposit_requests')
            ->where('status', 'approved')
            ->update(['player_notified_at' => DB::raw('reviewed_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deposit_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coupon_id');
            $table->dropColumn(['coupon_code', 'bonus_amount', 'player_notified_at']);
        });
    }
};
