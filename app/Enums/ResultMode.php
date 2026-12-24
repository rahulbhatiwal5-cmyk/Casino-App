<?php

namespace App\Enums;

use App\Game\Modes\FeverModeStrategy;
use App\Game\Modes\HouseModeStrategy;
use App\Game\Modes\NewPlayerWinStrategy;
use App\Game\Modes\ResultModeStrategy;

/**
 * The modes the admin can switch on to decide round results. Several can be on at once; they
 * are applied in the admin's priority order (see ResultPicker).
 *
 * To add a mode: add a case here, give it a label, description and strategy class, and it shows
 * up on the admin Modes page (switched off, last in priority) with no migration needed.
 */
enum ResultMode: string
{
    case Fever = 'fever';
    case NewPlayerWin = 'new_player_win';
    case House = 'house';
    case Random = 'random';

    public function label(): string
    {
        return match ($this) {
            self::Fever => 'Fever mode',
            self::NewPlayerWin => 'New player win',
            self::House => 'House mode',
            self::Random => 'Random mode',
        };
    }

    /**
     * What the mode does, shown on the admin Modes page.
     */
    public function description(): string
    {
        return match ($this) {
            self::Fever => 'Every real player wins, every round. If players bet on too many different symbols for all of them to win, as many as possible do. Bots\' bets don\'t count. Keep it at priority 1, or a mode above it can overrule it.',
            self::NewPlayerWin => 'A real player wins each of their first rounds (how many is set below). When no new player bet in a round, this mode has no effect and the next mode decides.',
            self::House => 'The dice land where real players win the least: symbols no real player bet on first, then the smallest real bets. Bots\' bets don\'t count.',
            self::Random => 'Fair random roll: anyone can win. Modes below it in priority are not used.',
        };
    }

    /**
     * The class that narrows the possible dice for this mode, or null for a mode that just rolls
     * fairly from whatever is left (which also ends the selection).
     *
     * @return class-string<ResultModeStrategy>|null
     */
    public function strategy(): ?string
    {
        return match ($this) {
            self::Fever => FeverModeStrategy::class,
            self::NewPlayerWin => NewPlayerWinStrategy::class,
            self::House => HouseModeStrategy::class,
            self::Random => null,
        };
    }

    /**
     * Settings a fresh mode starts with.
     *
     * @return array<string, int>
     */
    public function defaultSettings(): array
    {
        return match ($this) {
            self::NewPlayerWin => ['winning_rounds' => NewPlayerWinStrategy::DEFAULT_WINNING_ROUNDS],
            default => [],
        };
    }
}
