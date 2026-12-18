<?php

namespace App\Models;

use App\Enums\OtpPurpose;
use Database\Factories\OtpVerificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;

/**
 * One OTP sent by SMS to a mobile number. The code is stored hashed, never in plain text.
 *
 * During sign-up the account doesn't exist yet, so user_id is filled in once the OTP is verified.
 */
#[Fillable(['user_id', 'country_code', 'mobile', 'purpose', 'code', 'attempts', 'expires_at', 'verified_at', 'ip_address'])]
#[Hidden(['code'])]
class OtpVerification extends Model
{
    /** @use HasFactory<OtpVerificationFactory> */
    use HasFactory;

    /**
     * Wrong guesses allowed on one OTP before a new one has to be requested.
     */
    public const MAX_ATTEMPTS = 5;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'purpose' => OtpPurpose::class,
            'code' => 'hashed',
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Whether the OTP is past its expiry time.
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * Whether the player has used up every guess on this OTP.
     */
    public function hasNoAttemptsLeft(): bool
    {
        return $this->attempts >= self::MAX_ATTEMPTS;
    }

    /**
     * Whether the typed code is this OTP.
     */
    public function matches(string $typedCode): bool
    {
        return Hash::check($typedCode, $this->code);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * OTPs sent to one mobile number for one purpose.
     *
     * @param  Builder<OtpVerification>  $query
     */
    #[Scope]
    protected function forMobile(Builder $query, string $countryCode, string $mobile, OtpPurpose $purpose): void
    {
        $query->where('country_code', $countryCode)->where('mobile', $mobile)->where('purpose', $purpose);
    }

    /**
     * OTPs nobody has verified yet.
     *
     * @param  Builder<OtpVerification>  $query
     */
    #[Scope]
    protected function unverified(Builder $query): void
    {
        $query->whereNull('verified_at');
    }
}
