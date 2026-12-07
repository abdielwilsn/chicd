<?php

namespace App\Http\Resources;

use App\Enums\TimesheetStatus;
use App\Models\Timesheet;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Where a monthly timesheet is in review, and who moved it there. Load
 * returner, approver, submitter and finaliser first.
 *
 * @mixin Timesheet
 */
class TimesheetStatusResource extends JsonResource
{
    /**
     * The status of the month's timesheet, which is Pending review when the
     * month has no timesheet row yet.
     *
     * @return array<string, mixed>
     */
    public static function forMonth(?Timesheet $timesheet): array
    {
        if ($timesheet === null) {
            return self::describe(TimesheetStatus::Pending);
        }

        return (new self($timesheet))->resolve();
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return self::describe($this->status, $this->resource);
    }

    /**
     * @return array{status: string, label: string, isLocked: bool, returnNote: string|null, returnedBy: string|null, returnedAt: string|null, approvedBy: string|null, approvedAt: string|null, submittedBy: string|null, submittedAt: string|null, finalisedBy: string|null, finalisedAt: string|null}
     */
    private static function describe(TimesheetStatus $status, ?Timesheet $timesheet = null): array
    {
        $isReturned = $status === TimesheetStatus::Returned;

        return [
            'status' => $status->value,
            'label' => $status->label(),
            'isLocked' => $status->isLocked(),
            'returnNote' => $isReturned ? $timesheet?->return_note : null,
            'returnedBy' => $isReturned ? $timesheet?->returner?->name : null,
            'returnedAt' => $isReturned ? self::date($timesheet?->returned_at) : null,
            'approvedBy' => $status->isLocked() ? $timesheet?->approver?->name : null,
            'approvedAt' => $status->isLocked() ? self::date($timesheet?->approved_at) : null,
            'submittedBy' => $timesheet?->submitter?->name,
            'submittedAt' => self::date($timesheet?->submitted_at),
            'finalisedBy' => $timesheet?->finaliser?->name,
            'finalisedAt' => self::date($timesheet?->finalised_at),
        ];
    }

    /**
     * A moment in the organisation's timezone, for display.
     */
    private static function date(?CarbonImmutable $moment): ?string
    {
        return $moment?->setTimezone(config('chicd.timezone'))->format('j F Y, H:i');
    }
}
