<?php

namespace App\Models;

use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An add money offer the admin defines: add at least "min_amount" and get "bonus_amount" extra coins.
 *
 * @property string $code
 * @property int $min_amount
 * @property int $bonus_amount
 * @property bool $is_active
 */
#[Fillable(['code', 'min_amount', 'bonus_amount', 'is_active'])]
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_amount' => 'integer',
            'bonus_amount' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Only coupons players can use right now.
     *
     * @param  Builder<Coupon>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Find a coupon players can use by its code, ignoring upper / lower case.
     */
    public static function findActiveByCode(?string $code): ?self
    {
        if (blank($code)) {
            return null;
        }

        return static::query()->active()->where('code', static::normalizeCode($code))->first();
    }

    /**
     * Codes are stored in capitals without spaces, e.g. "BONUS200".
     */
    public static function normalizeCode(string $code): string
    {
        return strtoupper((string) preg_replace('/\s+/', '', $code));
    }

    /**
     * Whether adding this much money earns the bonus.
     */
    public function appliesTo(int $amount): bool
    {
        return $amount >= $this->min_amount;
    }

    /**
     * One line for players, e.g. "Add ₹1,000 or more, get ₹200 bonus".
     */
    public function summary(): string
    {
        return 'Add ₹'.number_format($this->min_amount).' or more, get ₹'.number_format($this->bonus_amount).' bonus';
    }

    /**
     * @return HasMany<DepositRequest, $this>
     */
    public function depositRequests(): HasMany
    {
        return $this->hasMany(DepositRequest::class);
    }
}
