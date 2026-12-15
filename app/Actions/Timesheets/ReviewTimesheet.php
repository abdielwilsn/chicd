<?php

namespace App\Actions\Timesheets;

use App\Enums\PayrollStatus;
use App\Enums\Permission;
use App\Enums\TimesheetStatus;
use App\Models\Timesheet;
use App\Models\User;
use App\Notifications\TimesheetActivity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Moves a staff member's monthly timesheet through review:
 *
 * Pending review → Returned for correction → (resent) Pending review →
 * Approved → Submitted → Finalised.
 *
 * The reviewing officer returns, approves and submits; an administrator who
 * finalises timesheets finalises; an administrator who reviews attendance can
 * reopen a locked month with a reason. Every step is kept in the timesheet's
 * audit trail, and the person who acts next is notified.
 */
class ReviewTimesheet
{
    public function __construct(private BuildMonthlyTimesheet $buildTimesheet) {}

    /**
     * Why the month cannot be approved yet, if anything stops it.
     *
     * @return list<string>
     */
    public function approvalBlockers(User $member, CarbonImmutable $month, ?int $openRecords = null, ?int $pendingCorrections = null, ?int $awaitingLocationReview = null): array
    {
        if ($openRecords === null || $awaitingLocationReview === null) {
            $totals = $this->buildTimesheet->handle($member, $month)['totals'];
            $openRecords ??= $totals['openRecords'];
            $awaitingLocationReview ??= $totals['awaitingLocationReview'];
        }

        $pendingCorrections ??= $member->correctionRequests()->pending()->forMonth($month)->count();

        return array_values(array_filter([
            $month->addMonth()->isFuture() ? 'The month has not ended yet.' : null,
            $openRecords > 0 ? trans_choice('{1} One record is still open. Correct it with an end time first.|[2,*] :count records are still open. Correct them with end times first.', $openRecords) : null,
            $pendingCorrections > 0 ? trans_choice('{1} One correction request is waiting for a decision.|[2,*] :count correction requests are waiting for a decision.', $pendingCorrections) : null,
            $awaitingLocationReview > 0 ? trans_choice('{1} One clock-in outside an approved location is waiting for review.|[2,*] :count clock-ins outside an approved location are waiting for review.', $awaitingLocationReview) : null,
        ]));
    }

    /**
     * Send the timesheet back to the staff member to correct, with a note
     * saying what needs correcting.
     */
    public function returnForCorrection(User $member, CarbonImmutable $month, User $officer, string $note): Timesheet
    {
        $timesheet = $this->transition($member, $month, [TimesheetStatus::Pending], 'This timesheet can only be returned while it is pending review.', function (Timesheet $timesheet) use ($officer, $note): void {
            $timesheet->forceFill([
                'status' => TimesheetStatus::Returned,
                'return_note' => $note,
                'returned_by' => $officer->id,
                'returned_at' => now(),
            ])->save();

            $timesheet->logChange($officer, 'returned', $note);
        });

        $member->notify(new TimesheetActivity(TimesheetActivity::Returned, $month, $officer, member: $member));

        return $timesheet;
    }

    /**
     * The staff member sends a returned timesheet back for review once they
     * have asked for the corrections they need.
     */
    public function resubmit(User $member, CarbonImmutable $month): Timesheet
    {
        $timesheet = $this->transition($member, $month, [TimesheetStatus::Returned], 'Only a timesheet returned for correction can be sent back for review.', function (Timesheet $timesheet) use ($member): void {
            $timesheet->forceFill(['status' => TimesheetStatus::Pending])->save();
            $timesheet->logChange($member, 'resubmitted', 'Sent back for review after correction.');
        });

        $reviewer = $member->timesheetReviewerId() === null ? null : User::query()->whereNull('deactivated_at')->find($member->timesheetReviewerId());
        $reviewer?->notify(new TimesheetActivity(TimesheetActivity::Resubmitted, $month, $member, member: $member));

        return $timesheet;
    }

    /**
     * Approve the month, which locks its records. It can only be approved
     * once it has ended, with every record closed and every correction
     * request dealt with.
     */
    public function approve(User $member, CarbonImmutable $month, User $officer): Timesheet
    {
        $blockers = $this->approvalBlockers($member, $month);

        if ($blockers !== []) {
            throw ValidationException::withMessages(['approval' => $blockers]);
        }

        return $this->transition($member, $month, [TimesheetStatus::Pending, TimesheetStatus::Returned], 'This timesheet is already approved.', function (Timesheet $timesheet) use ($officer): void {
            $timesheet->forceFill([
                'status' => TimesheetStatus::Approved,
                'approved_by' => $officer->id,
                'approved_at' => now(),
            ])->save();

            $timesheet->logChange($officer, 'approved', 'Timesheet approved.');
        });
    }

    /**
     * Submit approved timesheets for finalising, telling the administrators
     * who finalise them once for the whole batch.
     *
     * @param  EloquentCollection<int, Timesheet>  $timesheets  Approved timesheets for the same month
     */
    public function submit(EloquentCollection $timesheets, CarbonImmutable $month, User $officer): int
    {
        $submitted = 0;
        $timesheets->loadMissing('user');

        DB::transaction(function () use ($timesheets, $officer, &$submitted): void {
            foreach ($timesheets as $timesheet) {
                $timesheet = Timesheet::query()->lockForUpdate()->findOrFail($timesheet->id);

                if ($timesheet->status !== TimesheetStatus::Approved) {
                    continue;
                }

                $timesheet->forceFill([
                    'status' => TimesheetStatus::Submitted,
                    'submitted_by' => $officer->id,
                    'submitted_at' => now(),
                ])->save();

                $timesheet->logChange($officer, 'submitted', 'Submitted for finalising.');
                $submitted++;
            }
        });

        if ($submitted > 0) {
            Notification::send(
                $this->finalisers($timesheets->pluck('user'), $officer),
                new TimesheetActivity(TimesheetActivity::Submitted, $month, $officer, count: $submitted),
            );
        }

        return $submitted;
    }

    /**
     * Submit one approved timesheet for finalising.
     */
    public function submitOne(User $member, CarbonImmutable $month, User $officer): void
    {
        $timesheet = $member->timesheets()->forMonth($month)->first();

        if ($timesheet?->status !== TimesheetStatus::Approved) {
            throw ValidationException::withMessages(['approval' => 'Only an approved timesheet can be submitted.']);
        }

        $timesheet->setRelation('user', $member);
        $this->submit(new EloquentCollection([$timesheet]), $month, $officer);
    }

    /**
     * Finalise submitted timesheets, so their pay can be approved.
     *
     * @param  Collection<int, Timesheet>  $timesheets
     */
    public function finalise(Collection $timesheets, User $officer): int
    {
        $finalised = 0;

        DB::transaction(function () use ($timesheets, $officer, &$finalised): void {
            foreach ($timesheets as $timesheet) {
                $timesheet = Timesheet::query()->lockForUpdate()->findOrFail($timesheet->id);

                if ($timesheet->status !== TimesheetStatus::Submitted) {
                    continue;
                }

                $timesheet->forceFill([
                    'status' => TimesheetStatus::Finalised,
                    'finalised_by' => $officer->id,
                    'finalised_at' => now(),
                ])->save();

                $timesheet->logChange($officer, 'finalised', 'Timesheet finalised for payroll.');
                $finalised++;
            }
        });

        return $finalised;
    }

    /**
     * Reopen a locked month so its records can be corrected again. It goes
     * back to Pending review and has to be approved, submitted and finalised
     * again. A month whose pay is approved or paid cannot be reopened.
     */
    public function reopen(User $member, CarbonImmutable $month, User $officer, string $reason): Timesheet
    {
        if ($member->payrollRecords()->forMonth($month)->whereNot('status', PayrollStatus::Pending)->exists()) {
            throw ValidationException::withMessages(['reason' => 'The pay for this month is already approved or paid. Move the pay back to Pending on the Payroll page first.']);
        }

        return $this->transition($member, $month, TimesheetStatus::locking(), 'Only an approved, submitted or finalised timesheet can be reopened.', function (Timesheet $timesheet) use ($officer, $reason): void {
            $timesheet->forceFill([
                'status' => TimesheetStatus::Pending,
                'approved_by' => null,
                'approved_at' => null,
                'submitted_by' => null,
                'submitted_at' => null,
                'finalised_by' => null,
                'finalised_at' => null,
            ])->save();

            $timesheet->logChange($officer, 'reopened', $reason);
        });
    }

    /**
     * Active administrators who can finalise the timesheets of any of the
     * members, other than the officer who submitted them.
     *
     * @param  Collection<int, User>  $members
     * @return Collection<int, User>
     */
    public function finalisers(Collection $members, ?User $except = null): Collection
    {
        return User::query()
            ->whereNull('deactivated_at')
            ->when($except, fn ($query) => $query->whereKeyNot($except->id))
            ->get()
            ->filter(fn (User $user): bool => $user->hasPermission(Permission::FinaliseTimesheets)
                && $members->contains(fn (User $member): bool => $user->canAccessStaffMember($member)))
            ->values();
    }

    /**
     * Change the month's timesheet, creating it as Pending review if it has
     * no row yet, provided it is in one of the allowed statuses.
     *
     * @param  list<TimesheetStatus>  $from
     * @param  callable(Timesheet): void  $change
     */
    private function transition(User $member, CarbonImmutable $month, array $from, string $refusal, callable $change): Timesheet
    {
        return DB::transaction(function () use ($member, $month, $from, $refusal, $change): Timesheet {
            $timesheet = $member->timesheets()->forMonth($month)->lockForUpdate()->first()
                ?? $member->timesheets()->make(['month' => $month->format('Y-m-01')])->forceFill(['status' => TimesheetStatus::Pending]);

            if (! in_array($timesheet->status, $from, true)) {
                throw ValidationException::withMessages(['approval' => $refusal]);
            }

            if (! $timesheet->exists) {
                $timesheet->save();
            }

            $change($timesheet);

            return $timesheet;
        });
    }
}
