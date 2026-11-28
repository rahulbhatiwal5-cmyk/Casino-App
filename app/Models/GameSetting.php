<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Admin-controlled game options. The table holds a single row; use GameSetting::current().
 */
#[Fillable(['countdown_seconds'])]
class GameSetting extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'countdown_seconds' => 'integer',
        ];
    }

    /**
     * The settings row, created with the column defaults the first time it is needed.
     */
    public static function current(): self
    {
        return self::query()->oldest('id')->firstOrCreate()->refresh();
    }
}
