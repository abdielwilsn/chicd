<?php

namespace App\Models;

use App\Concerns\HasRecordChanges;
use App\Enums\TimesheetStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\TimesheetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The review state of one staff member's month. The hours themselves are not
 * stored: they are worked out from the office sessions and field activities,
 * which cannot change once the month is approved.
 *
 * @property int $id
 * @property int $user_id
 * @property CarbonImmutable $month
 * @property TimesheetStatus $status
 * @property string|null $return_note
 * @property int|null $returned_by
 * @property CarbonImmutable|null $returned_at
 * @property int|null $approved_by
 * @property CarbonImmutable|null $approved_at
 * @property int|null $submitted_by
 * @property CarbonImmutable|null $submitted_at
 * @property int|null $finalised_by
 * @property CarbonImmutable|null $finalised_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['month'])]
class Timesheet extends Model
{
    /** @use HasFactory<TimesheetFactory> */
    use HasFactory, HasRecordChanges;

    /**
     * The officers shown with the timesheet's status.
     *
     * @var list<string>
     */
    public const array ReviewRelations = ['returner', 'approver', 'submitter', 'finaliser'];

    /**
     * Whether the month is approved or further on, which locks its records.
     */
    public function isLocked(): bool
    {
        return $this->status->isLocked();
    }

    /**
     * Whether the month is finalised, so its pay can be approved.
     */
    public function isFinalised(): bool
    {
        return $this->status === TimesheetStatus::Finalised;
    }

    /**
     * Whether any of the user's timesheets from the month containing the first
     * date to the month containing the last date is locked.
     */
    public static function anyLockedBetween(User $user, CarbonInterface $from, CarbonInterface $to): bool
    {
        return static::query()
            ->whereBelongsTo($user)
            ->whereIn('status', TimesheetStatus::locking())
            ->whereDate('month', '>=', $from->format('Y-m-01'))
            ->whereDate('month', '<=', $to->format('Y-m-01'))
            ->exists();
    }

    /**
     * Whether the user's timesheet for the month containing the given moment
     * is locked against changes.
     */
    public static function isLockedFor(User $user, CarbonInterface $moment): bool
    {
        $month = CarbonImmutable::instance($moment)->setTimezone(config('chicd.timezone'))->startOfMonth();

        return static::query()
            ->whereBelongsTo($user)
            ->forMonth($month)
            ->whereIn('status', TimesheetStatus::locking())
            ->exists();
    }

    /**
     * Timesheets for the month starting at the given moment (organisation time).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forMonth(Builder $query, CarbonInterface $month): void
    {
        $query->whereDate('month', $month->format('Y-m-01'));
    }

    /**
     * The staff member the timesheet belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The officer who approved the timesheet.
     *
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * The officer who last returned the timesheet for correction.
     *
     * @return BelongsTo<User, $this>
     */
    public function returner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    /**
     * The officer who submitted the timesheet.
     *
     * @return BelongsTo<User, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * The administrator who finalised the timesheet.
     *
     * @return BelongsTo<User, $this>
     */
    public function finaliser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalised_by');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'month' => 'date',
            'status' => TimesheetStatus::class,
            'returned_at' => 'datetime',
            'approved_at' => 'datetime',
            'submitted_at' => 'datetime',
            'finalised_at' => 'datetime',
        ];
    }
}
