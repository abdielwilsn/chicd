<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\WorkScheduleExceptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A day on which a staff member's hours differ from their weekly schedule:
 * a changed shift, an extra working day, or a day off. With no times, the
 * day is not a working day.
 *
 * @property int $id
 * @property int $user_id
 * @property CarbonImmutable $date
 * @property string|null $starts_at HH:MM, organisation time
 * @property string|null $ends_at HH:MM, organisation time
 * @property string|null $note
 * @property int|null $created_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['date', 'starts_at', 'ends_at', 'note'])]
class WorkScheduleException extends Model
{
    /** @use HasFactory<WorkScheduleExceptionFactory> */
    use HasFactory;

    /**
     * Whether the staff member works on the day.
     */
    public function isWorkingDay(): bool
    {
        return $this->starts_at !== null;
    }

    /**
     * The staff member the exception is for.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }
}
