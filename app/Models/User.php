<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\DepositStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'country_code', 'mobile', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'balance' => 'integer',
            'wagering_remaining' => 'integer',
            'is_bot' => 'boolean',
            'is_active' => 'boolean',
            'is_admin' => 'boolean',
        ];
    }

    /**
     * Give every new account its own invite code.
     */
    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            $user->referral_code ??= static::generateUniqueReferralCode();
        });
    }

    /**
     * An 8 character code no other account uses, e.g. "K7Q2ZP4M".
     */
    public static function generateUniqueReferralCode(): string
    {
        do {
            $referralCode = Str::upper(Str::random(8));
        } while (static::query()->where('referral_code', $referralCode)->exists());

        return $referralCode;
    }

    /**
     * The registration link this player shares to invite friends.
     */
    public function inviteLink(): string
    {
        return route('register', ['ref' => $this->referral_code]);
    }

    /**
     * Whether the player still has to bet before they can withdraw.
     */
    public function hasPendingWagering(): bool
    {
        return $this->wagering_remaining > 0;
    }

    /**
     * Whether an add money request is still waiting for the admin, or was approved and its
     * "money added" popup not shown yet, so the player's pages should keep checking for it.
     */
    public function isAwaitingDepositNews(): bool
    {
        return $this->depositRequests()
            ->where(fn (Builder $query) => $query
                ->where('status', DepositStatus::Pending)
                ->orWhere(fn (Builder $query) => $query->awaitingPlayerNotice()))
            ->exists();
    }

    /**
     * Whether the admin blocked this real player, so they must not be signed in.
     *
     * Only an explicit false counts: a freshly created model has no is_active loaded yet (the column defaults to true).
     */
    public function isBlocked(): bool
    {
        return ! $this->is_bot && $this->is_active === false;
    }

    /**
     * The player whose invite link this account signed up with.
     *
     * @return BelongsTo<User, $this>
     */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    /**
     * The players who signed up with this account's invite link.
     *
     * @return HasMany<User, $this>
     */
    public function referredPlayers(): HasMany
    {
        return $this->hasMany(User::class, 'referred_by');
    }

    /**
     * Invite rewards this player earned, claimed or still waiting to be claimed.
     *
     * @return HasMany<ReferralReward, $this>
     */
    public function referralRewards(): HasMany
    {
        return $this->hasMany(ReferralReward::class);
    }

    /**
     * SMS OTPs this player verified.
     *
     * @return HasMany<OtpVerification, $this>
     */
    public function otpVerifications(): HasMany
    {
        return $this->hasMany(OtpVerification::class);
    }

    /**
     * @return HasMany<Bet, $this>
     */
    public function bets(): HasMany
    {
        return $this->hasMany(Bet::class);
    }

    /**
     * @return HasMany<WalletTransaction, $this>
     */
    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    /**
     * @return HasMany<WithdrawalRequest, $this>
     */
    public function withdrawalRequests(): HasMany
    {
        return $this->hasMany(WithdrawalRequest::class);
    }

    /**
     * @return HasMany<ProblemReport, $this>
     */
    public function problemReports(): HasMany
    {
        return $this->hasMany(ProblemReport::class);
    }

    /**
     * @return HasMany<DepositRequest, $this>
     */
    public function depositRequests(): HasMany
    {
        return $this->hasMany(DepositRequest::class);
    }

    /**
     * Only the simulated bot players.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function bots(Builder $query): void
    {
        $query->where('is_bot', true);
    }

    /**
     * Only real (human) players.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function players(Builder $query): void
    {
        $query->where('is_bot', false);
    }

    /**
     * Only accounts that are switched on in the admin panel.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
