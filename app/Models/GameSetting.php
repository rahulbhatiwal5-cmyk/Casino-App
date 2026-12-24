<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Admin-controlled game options. The table holds a single row; use GameSetting::current().
 */
#[Fillable(['countdown_seconds', 'deposit_qr_path', 'min_withdrawal', 'max_withdrawal', 'welcome_bonus', 'wagering_percent', 'referral_signup_bonus', 'referral_deposit_percent'])]
class GameSetting extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'countdown_seconds' => 'integer',
            'min_withdrawal' => 'integer',
            'max_withdrawal' => 'integer',
            'welcome_bonus' => 'integer',
            'wagering_percent' => 'integer',
            'referral_signup_bonus' => 'integer',
            'referral_deposit_percent' => 'integer',
        ];
    }

    /**
     * The settings row, created with the column defaults the first time it is needed.
     */
    public static function current(): self
    {
        return self::query()->oldest('id')->firstOrCreate()->refresh();
    }

    /**
     * How much a player must bet before withdrawing after this many coins are added, rounded up to a whole rupee.
     */
    public function wageringFor(int $creditedAmount): int
    {
        return (int) ceil($creditedAmount * $this->wagering_percent / 100);
    }

    /**
     * What an inviter earns from a friend's first deposit of this amount, rounded down to a whole rupee.
     */
    public function referralDepositBonusFor(int $depositAmount): int
    {
        return intdiv($depositAmount * $this->referral_deposit_percent, 100);
    }

    /**
     * Public URL of the admin's demo QR picture, or null to show the built-in demo pattern.
     */
    public function depositQrUrl(): ?string
    {
        return $this->deposit_qr_path === null ? null : Storage::disk('public')->url($this->deposit_qr_path);
    }
}
