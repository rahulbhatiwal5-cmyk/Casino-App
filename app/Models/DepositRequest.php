<?php

namespace App\Models;

use App\Enums\DepositStatus;
use Database\Factories\DepositRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'amount', 'utr', 'coupon_id', 'coupon_code', 'bonus_amount', 'status', 'admin_note', 'reviewed_by', 'reviewed_at', 'player_notified_at'])]
class DepositRequest extends Model
{
    /** @use HasFactory<DepositRequestFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status' => DepositStatus::class,
            'amount' => 'integer',
            'bonus_amount' => 'integer',
            'reviewed_at' => 'datetime',
            'player_notified_at' => 'datetime',
        ];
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
     * The coupon the player picked, if the admin hasn't deleted it since.
     *
     * @return BelongsTo<Coupon, $this>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function isPending(): bool
    {
        return $this->status === DepositStatus::Pending;
    }

    /**
     * The deposit plus the coupon bonus: everything the player gets once approved.
     */
    public function totalCredit(): int
    {
        return $this->amount + $this->bonus_amount;
    }

    /**
     * Approved requests whose "money added" popup the player hasn't seen yet.
     *
     * @param  Builder<DepositRequest>  $query
     */
    #[Scope]
    protected function awaitingPlayerNotice(Builder $query): void
    {
        $query->where('status', DepositStatus::Approved)->whereNull('player_notified_at');
    }
}
