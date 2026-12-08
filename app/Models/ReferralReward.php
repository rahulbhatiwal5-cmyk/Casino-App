<?php

namespace App\Models;

use App\Enums\ReferralRewardReason;
use Database\Factories\ReferralRewardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Demo coins an inviter earned from a friend's invite link. They stay here until the inviter
 * claims them on the Earn Money page, which moves them into the wallet.
 */
#[Fillable(['user_id', 'invited_player_id', 'reason', 'amount', 'description', 'claimed_at'])]
class ReferralReward extends Model
{
    /** @use HasFactory<ReferralRewardFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'reason' => ReferralRewardReason::class,
            'amount' => 'integer',
            'claimed_at' => 'datetime',
        ];
    }

    /**
     * The inviter who earned the reward.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The friend who joined with the invite link.
     *
     * @return BelongsTo<User, $this>
     */
    public function invitedPlayer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_player_id');
    }

    public function isClaimed(): bool
    {
        return $this->claimed_at !== null;
    }

    /**
     * Only rewards still waiting to be claimed.
     *
     * @param  Builder<ReferralReward>  $query
     */
    #[Scope]
    protected function unclaimed(Builder $query): void
    {
        $query->whereNull('claimed_at');
    }
}
