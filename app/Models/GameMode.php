<?php

namespace App\Models;

use App\Enums\ResultMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The admin's on / off switch, priority and settings for one ResultMode. Priority 1 is applied first.
 *
 * @property ResultMode $mode
 * @property bool $is_enabled
 * @property int $priority
 * @property array<string, int> $settings
 */
#[Fillable(['mode', 'is_enabled', 'priority', 'settings'])]
class GameMode extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mode' => ResultMode::class,
            'is_enabled' => 'boolean',
            'priority' => 'integer',
            'settings' => 'array',
        ];
    }

    /**
     * Every mode in priority order. A mode added to ResultMode since the last visit gets a row,
     * switched off and last in priority.
     *
     * @return Collection<int, GameMode>
     */
    public static function allInPriorityOrder(): Collection
    {
        $gameModes = self::query()->get()->keyBy(fn (GameMode $gameMode): string => $gameMode->mode->value);
        $lowestPriority = (int) $gameModes->max('priority');

        foreach (ResultMode::cases() as $mode) {
            if (! $gameModes->has($mode->value)) {
                $gameModes[$mode->value] = self::query()->create([
                    'mode' => $mode,
                    'is_enabled' => false,
                    'priority' => ++$lowestPriority,
                    'settings' => $mode->defaultSettings(),
                ]);
            }
        }

        return $gameModes->sortBy('priority')->values();
    }

    /**
     * The modes switched on, priority 1 first.
     *
     * @return Collection<int, GameMode>
     */
    public static function enabledInPriorityOrder(): Collection
    {
        return self::query()->where('is_enabled', true)->orderBy('priority')->get();
    }

    /**
     * One of this mode's settings, falling back to the mode's default.
     */
    public function setting(string $key): int
    {
        return (int) ($this->settings[$key] ?? $this->mode->defaultSettings()[$key] ?? 0);
    }
}
