<?php

namespace App\Models;

use App\Enums\WithdrawalMethod;
use App\Enums\WithdrawalStatus;
use Database\Factories\WithdrawalRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A player's demo "withdraw coins" request. No real money is ever paid out.
 */
#[Fillable(['user_id', 'amount', 'tax_amount', 'payout_amount', 'method', 'upi_id', 'upi_qr_path', 'bank_account_name', 'bank_account_number', 'bank_ifsc', 'status', 'admin_note', 'reviewed_by', 'reviewed_at'])]
class WithdrawalRequest extends Model
{
    /** @use HasFactory<WithdrawalRequestFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status' => WithdrawalStatus::class,
            'method' => WithdrawalMethod::class,
            'amount' => 'integer',
            'tax_amount' => 'integer',
            'payout_amount' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * The tax taken out of a withdrawal of $amount coins, rounded up to a whole coin.
     */
    public static function taxFor(int $amount): int
    {
        return (int) ceil($amount * config('game.withdrawal_tax_percent') / 100);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Where the coins go, short enough for a list: the UPI ID or the bank account's last four digits.
     */
    public function payoutTarget(): string
    {
        return $this->method === WithdrawalMethod::Bank
            ? 'Bank ••'.substr((string) $this->bank_account_number, -4)
            : (string) $this->upi_id;
    }

    /**
     * Public URL of the player's QR picture (an unscannable demo copy), if they added one.
     */
    public function upiQrUrl(): ?string
    {
        return $this->upi_qr_path === null ? null : Storage::disk('public')->url($this->upi_qr_path);
    }

    public function isPending(): bool
    {
        return $this->status === WithdrawalStatus::Pending;
    }
}
