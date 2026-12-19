<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Admin-controlled game options. The table holds a single row; use GameSetting::current().
 */
#[Fillable(['countdown_seconds', 'deposit_qr_path', 'min_withdrawal', 'max_withdrawal', 'house_mode'])]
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
            'min_withdrawal' => 'integer',
            'max_withdrawal' => 'integer',
            'house_mode' => 'boolean',
        ];
    }

    /**
     * The settings row, created with the column defaults the first time it is needed.
     */
    public static function current(): self
    {
        return self::query()->oldest('id')->firstOrCreate()->refresh();
    }

    /**
     * Public URL of the admin's demo QR picture, or null to show the built-in demo pattern.
     */
    public function depositQrUrl(): ?string
    {
        return $this->deposit_qr_path === null ? null : Storage::disk('public')->url($this->deposit_qr_path);
    }
}
