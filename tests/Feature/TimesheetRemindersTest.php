<?php

use App\Models\SiteSetting;
use App\Models\Timesheet;
use App\Models\User;
use App\Notifications\TimesheetActivity;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    SiteSetting::store([SiteSetting::TimesheetSubmissionDay => 5, SiteSetting::TimesheetReminderDays => 3]);

    $this->manager = User::factory()->create();
    $this->staff = User::factory()->count(2)->create(['line_manager_id' => $this->manager->id]);
});

test('reviewing officers are reminded before the deadline, on it, the day after and weekly while overdue', function (string $today, ?string $kind) {
    $this->travelTo($today.' 08:00:00');

    $this->artisan('timesheets:send-reminders')->assertSuccessful();

    if ($kind === null) {
        Notification::assertNothingSent();

        return;
    }

    Notification::assertSentTo($this->manager, TimesheetActivity::class, fn (TimesheetActivity $notification) => $notification->kind === $kind
        && $notification->month->format('Y-m') === '2026-11'
        && $notification->count === 2);
})->with([
    'three days before' => ['2026-12-02', TimesheetActivity::Reminder],
    'quiet day' => ['2026-12-03', null],
    'deadline' => ['2026-12-05', TimesheetActivity::Due],
    'day after' => ['2026-12-06', TimesheetActivity::Overdue],
    'not weekly yet' => ['2026-12-07', null],
    'a week later' => ['2026-12-13', TimesheetActivity::Overdue],
]);

test('submitted and finalised timesheets are no longer counted, and staff without a reviewer are left out', function () {
    $this->travelTo('2026-12-05 08:00:00');
    Timesheet::factory()->for($this->staff[0])->submitted()->create(['month' => '2026-11-01']);
    Timesheet::factory()->for($this->staff[1])->approved()->create(['month' => '2026-11-01']);
    User::factory()->create(['line_manager_id' => null]);

    $this->artisan('timesheets:send-reminders')->assertSuccessful();

    Notification::assertSentTo($this->manager, TimesheetActivity::class, fn (TimesheetActivity $notification) => $notification->count === 1);
    Notification::assertCount(1);
});

test('an officer with nothing outstanding is not reminded', function () {
    $this->travelTo('2026-12-05 08:00:00');
    Timesheet::factory()->for($this->staff[0])->finalised()->create(['month' => '2026-11-01']);
    Timesheet::factory()->for($this->staff[1])->submitted()->create(['month' => '2026-11-01']);

    $this->artisan('timesheets:send-reminders')->assertSuccessful();

    Notification::assertNothingSent();
});

test('the reminders follow the deadline an administrator sets', function () {
    SiteSetting::store([SiteSetting::TimesheetSubmissionDay => 10, SiteSetting::TimesheetReminderDays => 0]);
    $this->travelTo('2026-12-10 08:00:00');

    $this->artisan('timesheets:send-reminders')->assertSuccessful();

    Notification::assertSentTo($this->manager, TimesheetActivity::class, fn (TimesheetActivity $notification) => $notification->kind === TimesheetActivity::Due);
});
