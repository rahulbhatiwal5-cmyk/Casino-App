<?php

namespace App\Models;

use Database\Factories\PageVisitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One load of a player-facing page, for the admin's visit report.
 *
 * `page` is the route name. `visitor_key` tells visitors apart: "user:{id}" for a signed-in
 * player, "guest:" and a hash of the session id for a guest (the session id itself is never stored).
 */
#[Fillable(['page', 'user_id', 'visitor_key', 'visited_at'])]
class PageVisit extends Model
{
    /** @use HasFactory<PageVisitFactory> */
    use HasFactory, Prunable;

    /** Visits older than this are deleted by the daily model:prune run. */
    public const KEEP_DAYS = 7;

    /**
     * The pages that are recorded, by route name, with the name the admin sees.
     *
     * @var array<string, string>
     */
    public const PAGES = [
        'welcome' => 'Home',
        'jhindi-mindi' => 'Game',
        'help' => 'Help',
        'register' => 'Register',
        'register.otp' => 'Register · OTP',
        'login' => 'Login',
        'login.otp' => 'OTP login',
        'login.otp.code' => 'OTP login · code',
        'wallet' => 'Wallet',
        'wallet.deposits.create' => 'Add money',
        'wallet.withdrawals.create' => 'Withdraw',
        'my-bets' => 'My bets',
        'profile' => 'Profile',
        'earn-money' => 'Earn money',
        'report.create' => 'Report a problem',
    ];

    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'visited_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function label(): string
    {
        return self::PAGES[$this->page] ?? $this->page;
    }

    public function isGuest(): bool
    {
        return str_starts_with($this->visitor_key, 'guest:');
    }

    /**
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return static::query()->where('visited_at', '<', now()->subDays(self::KEEP_DAYS));
    }
}
