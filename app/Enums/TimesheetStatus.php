<?php

namespace App\Enums;

/**
 * Where a staff member's monthly timesheet is in review. A month with no
 * timesheet row yet is Pending review.
 *
 * The reviewing officer (the line manager, unless someone else is assigned)
 * reviews it, returns it for correction or approves it, then submits it to
 * the administrator who finalises it for payroll. From approval on, its
 * records are locked.
 */
enum TimesheetStatus: string
{
    case Pending = 'pending';
    case Returned = 'returned';
    case Approved = 'approved';
    case Submitted = 'submitted';
    case Finalised = 'finalised';

    /**
     * Human-readable label shown in the staff portal.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending review',
            self::Returned => 'Returned for correction',
            self::Approved => 'Approved',
            self::Submitted => 'Submitted',
            self::Finalised => 'Finalised',
        };
    }

    /**
     * Whether the month's records are locked against changes.
     */
    public function isLocked(): bool
    {
        return in_array($this, [self::Approved, self::Submitted, self::Finalised], true);
    }

    /**
     * The statuses that lock a month's records.
     *
     * @return list<self>
     */
    public static function locking(): array
    {
        return array_values(array_filter(self::cases(), fn (self $status): bool => $status->isLocked()));
    }
}
