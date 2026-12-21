<?php

namespace App\Models;

use App\Enums\ResultMode;
use App\Enums\RoundStatus;
use App\Enums\Symbol;
use Carbon\CarbonInterface;
use Database\Factories\RoundFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

/**
 * One game round.
 *
 * Timeline: starts_at → betting_closes_at (bets locked) → rolls_at (dice rolled, bets paid)
 * → result_at (countdown hits 0, dice hop and land on screen) → ends_at (next round starts).
 *
 * @property Collection<int, Symbol>|null $dice
 * @property Collection<int, Symbol>|null $admin_dice faces the admin picked; used instead of a random roll
 * @property Collection<int, ResultMode>|null $result_modes the admin's result modes that shaped the dice (see ResultPicker)
 * @property list<int>|null $bot_slot_targets how many bots bet in each config('game.bots.time_slots') slot
 */
#[Fillable(['status', 'starts_at', 'betting_closes_at', 'rolls_at', 'result_at', 'ends_at', 'dice', 'admin_dice', 'admin_dice_set_by', 'result_modes', 'bot_slot_targets', 'settled_at'])]
class Round extends Model
{
    /** @use HasFactory<RoundFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status' => RoundStatus::class,
            'starts_at' => 'datetime',
            'betting_closes_at' => 'datetime',
            'rolls_at' => 'datetime',
            'result_at' => 'datetime',
            'ends_at' => 'datetime',
            'settled_at' => 'datetime',
            'dice' => AsEnumCollection::of(Symbol::class),
            'admin_dice' => AsEnumCollection::of(Symbol::class),
            'bot_slot_targets' => 'array',
            'result_modes' => AsEnumCollection::of(ResultMode::class),
        ];
    }

    /**
     * @return HasMany<Bet, $this>
     */
    public function bets(): HasMany
    {
        return $this->hasMany(Bet::class);
    }

    /**
     * The preset result this round took its dice from, when it came from the preset queue.
     *
     * @return HasOne<PresetResult, $this>
     */
    public function presetResult(): HasOne
    {
        return $this->hasOne(PresetResult::class);
    }

    /**
     * The admin who picked this round's dice.
     *
     * @return BelongsTo<User, $this>
     */
    public function adminDiceSetter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_dice_set_by');
    }

    public function isAcceptingBets(?CarbonInterface $at = null): bool
    {
        return $this->status === RoundStatus::Open && ($at ?? now())->lessThan($this->betting_closes_at);
    }

    public function isSettled(): bool
    {
        return $this->status === RoundStatus::Settled;
    }

    /**
     * The admin can still pick (or clear) the dice until they are rolled.
     */
    public function canHaveResultSet(?CarbonInterface $at = null): bool
    {
        return $this->status === RoundStatus::Open && ($at ?? now())->lessThan($this->rolls_at);
    }

    /**
     * Whether players may see the result: the dice are rolled a moment before the countdown ends,
     * but stay secret until it hits 0.
     */
    public function hasResultShown(?CarbonInterface $at = null): bool
    {
        return $this->isSettled() && ($at ?? now())->greaterThanOrEqualTo($this->result_at);
    }

    /**
     * Whether the rolled dice are the ones the admin picked by hand or a result mode shaped. Admin pages only:
     * players are not told per round.
     */
    public function hasResultSetByAdmin(): bool
    {
        return $this->isSettled() && ($this->admin_dice !== null || $this->hasResultShapedByModes());
    }

    /**
     * Whether one of the admin's result modes (house mode, new player win, ...) shaped the dice.
     */
    public function hasResultShapedByModes(): bool
    {
        return $this->result_modes !== null && $this->result_modes->isNotEmpty();
    }

    /**
     * How many of the three dice show the given symbol (0 before the dice are rolled).
     */
    public function matchesFor(Symbol $symbol): int
    {
        return $this->dice?->filter(fn (Symbol $face): bool => $face === $symbol)->count() ?? 0;
    }
}
