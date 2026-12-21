<?php

namespace App\Models;

use App\Enums\Symbol;
use Database\Factories\PresetResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * Dice the admin saved for a future round, either pinned to one round number or waiting in a queue
 * ordered by position. When a round opens it takes the preset pinned to its number, otherwise the
 * first one in the queue, as its admin_dice (see RoundManager::openRound()).
 *
 * @property Collection<int, Symbol> $dice
 */
#[Fillable(['dice', 'position', 'round_number', 'created_by', 'round_id', 'used_at'])]
class PresetResult extends Model
{
    /** @use HasFactory<PresetResultFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'dice' => AsEnumCollection::of(Symbol::class),
            'position' => 'integer',
            'round_number' => 'integer',
            'used_at' => 'datetime',
        ];
    }

    /**
     * Queued presets no round has used yet, next one first. Presets pinned to a round number are left out.
     *
     * @param  Builder<PresetResult>  $query
     */
    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->whereNull('used_at')->whereNull('round_number')->orderBy('position')->orderBy('id');
    }

    /**
     * Unused presets pinned to a round number, lowest round first.
     *
     * @param  Builder<PresetResult>  $query
     */
    #[Scope]
    protected function scheduled(Builder $query): void
    {
        $query->whereNull('used_at')->whereNotNull('round_number')->orderBy('round_number');
    }

    /**
     * Whether this preset is pinned to a round number rather than waiting in the queue.
     */
    public function isScheduled(): bool
    {
        return $this->round_number !== null;
    }

    /**
     * Position for a preset added at the end of the queue.
     */
    public static function nextPosition(): int
    {
        return (int) self::query()->max('position') + 1;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The round that used this preset.
     *
     * @return BelongsTo<Round, $this>
     */
    public function round(): BelongsTo
    {
        return $this->belongsTo(Round::class);
    }
}
