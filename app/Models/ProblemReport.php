<?php

namespace App\Models;

use App\Enums\ProblemReportCategory;
use App\Enums\ProblemReportStatus;
use Database\Factories\ProblemReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A problem a player reported from the game menu, answered by an admin.
 */
#[Fillable(['user_id', 'category', 'message', 'status', 'admin_reply', 'resolved_by', 'resolved_at'])]
class ProblemReport extends Model
{
    /** @use HasFactory<ProblemReportFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'category' => ProblemReportCategory::class,
            'status' => ProblemReportStatus::class,
            'resolved_at' => 'datetime',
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
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function isOpen(): bool
    {
        return $this->status === ProblemReportStatus::Open;
    }
}
