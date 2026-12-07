<?php

namespace App\Console\Commands;

use App\Enums\TimesheetStatus;
use App\Models\SiteSetting;
use App\Models\Timesheet;
use App\Models\User;
use App\Notifications\TimesheetActivity;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

/**
 * Reminds reviewing officers about last month's timesheets they have not yet
 * submitted: the set number of days before the deadline, on the deadline,
 * and the day after it and weekly from then while any remain. Runs daily
 * from the scheduler.
 */
#[Signature('timesheets:send-reminders')]
#[Description('Remind reviewing officers about outstanding timesheets as the deadline nears and passes')]
class SendTimesheetReminders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $today = now(config('chicd.timezone'))->startOfDay();
        $month = $today->startOfMonth()->subMonthNoOverflow();
        $deadline = SiteSetting::timesheetDeadline($month);
        $kind = $this->reminderFor($today, $deadline);

        if ($kind === null) {
            $this->info('No reminders are due today.');

            return self::SUCCESS;
        }

        $outstandingByReviewer = $this->outstandingByReviewer($month);
        $reviewers = User::query()->whereNull('deactivated_at')->findMany($outstandingByReviewer->keys());

        foreach ($reviewers as $reviewer) {
            $reviewer->notify(new TimesheetActivity($kind, $month, count: $outstandingByReviewer->get($reviewer->id), deadline: $deadline));
        }

        $this->info(trans_choice('{0} No reviewing officers have outstanding timesheets.|{1} Reminded one reviewing officer.|[2,*] Reminded :count reviewing officers.', $reviewers->count()));

        return self::SUCCESS;
    }

    /**
     * Which reminder, if any, is due today.
     */
    private function reminderFor(CarbonImmutable $today, CarbonImmutable $deadline): ?string
    {
        $reminderDays = SiteSetting::timesheetSchedule()['reminderDays'];

        if ($today->equalTo($deadline)) {
            return TimesheetActivity::Due;
        }

        if ($reminderDays > 0 && $today->equalTo($deadline->subDays($reminderDays))) {
            return TimesheetActivity::Reminder;
        }

        $daysOverdue = (int) $deadline->diffInDays($today, false);

        return $daysOverdue >= 1 && ($daysOverdue - 1) % 7 === 0 ? TimesheetActivity::Overdue : null;
    }

    /**
     * How many of the month's timesheets each reviewing officer has not yet
     * submitted, keyed by officer. Staff with no reviewing officer are left
     * out; the Timesheet settings page lists them.
     *
     * @return Collection<int, int>
     */
    private function outstandingByReviewer(CarbonImmutable $month): Collection
    {
        $done = Timesheet::query()
            ->forMonth($month)
            ->whereIn('status', [TimesheetStatus::Submitted, TimesheetStatus::Finalised])
            ->pluck('user_id');

        return User::query()
            ->employedDuring($month)
            ->whereNotIn('id', $done)
            ->where(fn ($query) => $query->whereNull('employment_started_on')->orWhereDate('employment_started_on', '<=', $month->endOfMonth()->toDateString()))
            ->get()
            ->filter(fn (User $member): bool => $member->timesheetReviewerId() !== null && $member->timesheetReviewerId() !== $member->id)
            ->countBy(fn (User $member): int => $member->timesheetReviewerId());
    }
}
