<?php

namespace App\Models;

use App\Enums\Symbol;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Admin-controlled bot behaviour. The table holds a single row; use BotSetting::current().
 *
 * @property list<array{min: int, max: int}> $bots_per_time_slot one entry per config('game.bots.time_slots')
 * @property array<string, int> $symbol_weights keyed by Symbol value; a higher weight draws more bot bets
 */
#[Fillable(['is_enabled', 'bots_per_time_slot', 'min_bet_amount', 'max_bet_amount', 'max_bets_per_bot', 'symbol_weights'])]
class BotSetting extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'bots_per_time_slot' => 'array',
            'min_bet_amount' => 'integer',
            'max_bet_amount' => 'integer',
            'max_bets_per_bot' => 'integer',
            'symbol_weights' => 'array',
        ];
    }

    /**
     * The settings row, created with the default values the first time it is needed.
     */
    public static function current(): self
    {
        return self::query()->oldest('id')->firstOrCreate([], [
            'bots_per_time_slot' => collect(config('game.bots.time_slots'))
                ->map(fn (array $slot): array => ['min' => $slot['min_bots'], 'max' => $slot['max_bots']])
                ->all(),
            'symbol_weights' => collect(Symbol::cases())
                ->mapWithKeys(fn (Symbol $symbol): array => [$symbol->value => config('game.bots.default_symbol_weight')])
                ->all(),
        ])->refresh();
    }

    public function symbolWeight(Symbol $symbol): int
    {
        return (int) ($this->symbol_weights[$symbol->value] ?? 0);
    }
}
