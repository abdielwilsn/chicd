<?php

namespace App\Actions\Timesheets;

use App\Enums\RequestCategory;
use App\Models\LeaveRequest;
use App\Models\PublicHoliday;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\WorkScheduleException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Works out lateness, absence and leave for a staff member's month, from
 * their timesheet, their approved leave and the public holidays.
 *
 * The rules (standard hours are set under Attendance settings, each change
 * from a day onwards, so earlier days keep the hours they had):
 * - Working days are the days the staff member's own hours (or else the
 *   organisation's) say they work, changed by any exception for a single
 *   day, except public holidays, from the day the account was created until
 *   the day it was deactivated.
 * - A working day covered by approved leave or absence is a leave day,
 *   whatever else was recorded on it.
 * - Approved permission (for example, to come in late) excuses lateness on
 *   its day.
 * - Starting work (the first clock-in or field activity) after that day's
 *   scheduled start plus the grace period is late.
 * - A past working day with no record and no leave is an absence. Today only
 *   counts once it is over.
 *
 * @phpstan-import-type MonthlyTimesheet from BuildMonthlyTimesheet
 *
 * @phpstan-type AttendanceDay array{date: string, label: string}
 * @phpstan-type LateDay array{date: string, label: string, startedAt: string, scheduledStart: string}
 * @phpstan-type LeaveDay array{date: string, label: string, type: string}
 * @phpstan-type HolidayDay array{date: string, label: string, name: string}
 * @phpstan-type AttendanceSummary array{workingDays: int, lateDays: list<LateDay>, absentDays: list<AttendanceDay>, leaveDays: list<LeaveDay>, holidays: list<HolidayDay>}
 */
class SummariseAttendance
{
    /**
     * Summarise one staff member's month, loading their leave, their schedule
     * exceptions and the holidays.
     *
     * @param  MonthlyTimesheet  $timesheet
     * @return AttendanceSummary
     */
    public function handle(User $user, CarbonImmutable $month, array $timesheet): array
    {
        return $this->fromRecords(
            $user,
            $month,
            $timesheet,
            $user->leaveRequests()->approved()->overlapping($month, $month->endOfMonth())->get(),
            self::holidaysIn($month),
            self::scheduleExceptionsIn($month, $user),
        );
    }

    /**
     * Summarise a month from leave, holidays and schedule exceptions already
     * loaded.
     *
     * @param  MonthlyTimesheet  $timesheet
     * @param  Collection<int, LeaveRequest>  $approvedLeave  The staff member's approved leave
     * @param  Collection<string, PublicHoliday>  $holidays  Keyed by date (Y-m-d)
     * @param  Collection<string, WorkScheduleException>  $scheduleExceptions  The staff member's, keyed by date (Y-m-d)
     * @return AttendanceSummary
     */
    public function fromRecords(User $user, CarbonImmutable $month, array $timesheet, Collection $approvedLeave, Collection $holidays, Collection $scheduleExceptions): array
    {
        return $this->forPeriod($user, $month, $month->endOfMonth()->startOfDay(), $timesheet, $approvedLeave, $holidays, $scheduleExceptions);
    }

    /**
     * Summarise any run of days, loading the staff member's leave, their
     * schedule exceptions and the holidays.
     *
     * @param  CarbonImmutable  $from  The first day, in organisation time
     * @param  CarbonImmutable  $to  The last day (included), in organisation time
     * @param  MonthlyTimesheet  $timesheet  The records for the same days
     * @return AttendanceSummary
     */
    public function handlePeriod(User $user, CarbonImmutable $from, CarbonImmutable $to, array $timesheet): array
    {
        return $this->forPeriod(
            $user,
            $from,
            $to,
            $timesheet,
            $user->leaveRequests()->approved()->overlapping($from, $to)->get(),
            self::holidaysBetween($from, $to),
            self::scheduleExceptionsBetween($from, $to, $user),
        );
    }

    /**
     * Summarise any run of days from leave, holidays and schedule exceptions
     * already loaded.
     *
     * @param  CarbonImmutable  $from  The first day, in organisation time
     * @param  CarbonImmutable  $to  The last day (included), in organisation time
     * @param  MonthlyTimesheet  $timesheet
     * @param  Collection<int, LeaveRequest>  $approvedLeave  The staff member's approved leave
     * @param  Collection<string, PublicHoliday>  $holidays  Keyed by date (Y-m-d)
     * @param  Collection<string, WorkScheduleException>  $scheduleExceptions  The staff member's, keyed by date (Y-m-d)
     * @return AttendanceSummary
     */
    public function forPeriod(User $user, CarbonImmutable $from, CarbonImmutable $to, array $timesheet, Collection $approvedLeave, Collection $holidays, Collection $scheduleExceptions): array
    {
        $timezone = config('chicd.timezone');
        $today = now($timezone)->toDateString();
        $from = $from->startOfDay();
        $to = $to->startOfDay();

        $firstDay = max($from->toDateString(), $user->created_at?->setTimezone($timezone)->toDateString() ?? $from->toDateString());
        $lastDay = min($to->toDateString(), $user->deactivated_at?->setTimezone($timezone)->toDateString() ?? $to->toDateString());

        $startedAtByDate = $this->firstStartByDate($timesheet);
        $leaveByDate = $this->leaveTypeByDate($approvedLeave->where('category', '!==', RequestCategory::Permission));
        $permittedDates = $this->datesCovered($approvedLeave->where('category', RequestCategory::Permission));

        $summary = ['workingDays' => 0, 'lateDays' => [], 'absentDays' => [], 'leaveDays' => [], 'holidays' => []];

        for ($day = $from; $day->lessThanOrEqualTo($to); $day = $day->addDay()) {
            $date = $day->toDateString();
            $hours = $this->hoursOn($date, $user->weeklySchedule($date)[$day->dayOfWeekIso], $scheduleExceptions);

            if ($date < $firstDay || $date > $lastDay || $hours === null) {
                continue;
            }

            $label = $day->format('l j F');

            if ($holidays->has($date)) {
                $summary['holidays'][] = ['date' => $date, 'label' => $label, 'name' => $holidays->get($date)->name];

                continue;
            }

            $summary['workingDays']++;

            if (isset($leaveByDate[$date])) {
                $summary['leaveDays'][] = ['date' => $date, 'label' => $label, 'type' => $leaveByDate[$date]];
            } elseif (isset($startedAtByDate[$date])) {
                if (! isset($permittedDates[$date]) && $startedAtByDate[$date]->greaterThan($day->setTimeFromTimeString($hours['start'])->addMinutes(SiteSetting::workingHoursOn($date)['grace_minutes']))) {
                    $summary['lateDays'][] = ['date' => $date, 'label' => $label, 'startedAt' => $startedAtByDate[$date]->format('H:i'), 'scheduledStart' => $hours['start']];
                }
            } elseif ($date < $today) {
                $summary['absentDays'][] = ['date' => $date, 'label' => $label];
            }
        }

        return $summary;
    }

    /**
     * The lateness rule for a staff member in words, such as "08:00 (with 15
     * minutes' grace)", or "the scheduled start time (...)" when their start
     * time varies from day to day.
     */
    public static function lateAfterLabel(User $user): string
    {
        $graceMinutes = SiteSetting::workingHoursOn(now(config('chicd.timezone'))->toDateString())['grace_minutes'];
        $startTimes = collect($user->weeklySchedule())->filter()->pluck('start')->unique();

        return ($startTimes->count() === 1 ? $startTimes->first() : 'the scheduled start time')
            .($graceMinutes > 0 ? " (with {$graceMinutes} minutes' grace)" : '');
    }

    /**
     * Schedule exceptions in a month, for one staff member or everyone,
     * keyed by date for one staff member, or grouped by staff member and then
     * keyed by date for everyone.
     *
     * @return ($user is null ? Collection<int, Collection<string, WorkScheduleException>> : Collection<string, WorkScheduleException>)
     */
    public static function scheduleExceptionsIn(CarbonImmutable $month, ?User $user = null): Collection
    {
        return self::scheduleExceptionsBetween($month, $month->endOfMonth(), $user);
    }

    /**
     * Schedule exceptions between two days (both included), for one staff
     * member or everyone, as scheduleExceptionsIn() returns them.
     *
     * @return ($user is null ? Collection<int, Collection<string, WorkScheduleException>> : Collection<string, WorkScheduleException>)
     */
    public static function scheduleExceptionsBetween(CarbonImmutable $from, CarbonImmutable $to, ?User $user = null): Collection
    {
        $exceptions = WorkScheduleException::query()
            ->when($user, fn ($query) => $query->whereBelongsTo($user))
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->get();

        $byDate = fn (Collection $exceptions): Collection => $exceptions->keyBy(fn (WorkScheduleException $exception): string => $exception->date->toDateString());

        return $user ? $byDate($exceptions) : $exceptions->groupBy('user_id')->map($byDate);
    }

    /**
     * The hours worked on a date: the day's exception if there is one, or
     * else the weekly hours for that day. Null when the day is not worked.
     *
     * @param  array{start: string, end: string}|null  $weeklyHours
     * @param  Collection<string, WorkScheduleException>  $scheduleExceptions
     * @return array{start: string, end: string}|null
     */
    private function hoursOn(string $date, ?array $weeklyHours, Collection $scheduleExceptions): ?array
    {
        $exception = $scheduleExceptions->get($date);

        if ($exception === null) {
            return $weeklyHours;
        }

        return $exception->isWorkingDay() ? ['start' => $exception->starts_at, 'end' => $exception->ends_at] : null;
    }

    /**
     * The public holidays in a month, keyed by date.
     *
     * @return Collection<string, PublicHoliday>
     */
    public static function holidaysIn(CarbonImmutable $month): Collection
    {
        return self::holidaysBetween($month, $month->endOfMonth());
    }

    /**
     * The public holidays between two days (both included), keyed by date.
     *
     * @return Collection<string, PublicHoliday>
     */
    public static function holidaysBetween(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return PublicHoliday::query()
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->get()
            ->keyBy(fn (PublicHoliday $holiday): string => $holiday->date->toDateString());
    }

    /**
     * When work started each day: the earliest clock-in or field activity
     * start, in organisation time.
     *
     * @param  MonthlyTimesheet  $timesheet
     * @return array<string, CarbonImmutable>
     */
    private function firstStartByDate(array $timesheet): array
    {
        $timezone = config('chicd.timezone');
        $startedAt = [];

        foreach ($timesheet['days'] as $day) {
            $starts = [
                ...$day['officeAttendances']->filter->countsTowardsAttendance()->map(fn ($attendance) => $attendance->clocked_in_at)->all(),
                ...$day['fieldActivities']->map(fn ($activity) => $activity->started_at)->all(),
            ];

            if ($starts !== []) {
                $startedAt[$day['date']] = CarbonImmutable::instance(min($starts))->setTimezone($timezone);
            }
        }

        return $startedAt;
    }

    /**
     * The dates covered by approved requests.
     *
     * @param  Collection<int, LeaveRequest>  $requests
     * @return array<string, true>
     */
    private function datesCovered(Collection $requests): array
    {
        $dates = [];

        foreach ($requests as $request) {
            for ($day = $request->starts_on; $day->lessThanOrEqualTo($request->ends_on); $day = $day->addDay()) {
                $dates[$day->toDateString()] = true;
            }
        }

        return $dates;
    }

    /**
     * The leave type label for each date covered by approved leave or
     * absence.
     *
     * @param  Collection<int, LeaveRequest>  $approvedLeave
     * @return array<string, string>
     */
    private function leaveTypeByDate(Collection $approvedLeave): array
    {
        $types = [];

        foreach ($approvedLeave as $leave) {
            for ($day = $leave->starts_on; $day->lessThanOrEqualTo($leave->ends_on); $day = $day->addDay()) {
                $types[$day->toDateString()] = $leave->typeLabel();
            }
        }

        return $types;
    }
}
