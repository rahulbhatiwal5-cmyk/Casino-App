<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Withdrawals can now go to a UPI ID (with an optional QR picture) or a bank account,
     * and a tax is taken out of what the player receives.
     */
    public function up(): void
    {
        Schema::table('withdrawal_requests', function (Blueprint $table) {
            $table->unsignedBigInteger('tax_amount')->default(0)->after('amount');
            $table->unsignedBigInteger('payout_amount')->default(0)->after('tax_amount');
            $table->string('method', 10)->default('upi')->after('payout_amount');
            $table->string('upi_id', 60)->nullable()->change();
            $table->string('upi_qr_path')->nullable()->after('upi_id');
            $table->string('bank_account_name', 60)->nullable()->after('upi_qr_path');
            $table->string('bank_account_number', 18)->nullable()->after('bank_account_name');
            $table->string('bank_ifsc', 11)->nullable()->after('bank_account_number');
        });

        /* Older requests had no tax: the player gets the full amount. */
        DB::table('withdrawal_requests')->update(['payout_amount' => DB::raw('amount')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('withdrawal_requests')->whereNull('upi_id')->update(['upi_id' => '']);

        Schema::table('withdrawal_requests', function (Blueprint $table) {
            $table->dropColumn(['tax_amount', 'payout_amount', 'method', 'upi_qr_path', 'bank_account_name', 'bank_account_number', 'bank_ifsc']);
            $table->string('upi_id', 60)->nullable(false)->change();
        });
    }
};
