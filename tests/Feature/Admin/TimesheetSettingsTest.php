<?php

use App\Enums\Permission;
use App\Models\SiteSetting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-12-03 10:00:00');
    $this->admin = User::factory()->restrictedAdmin([Permission::ConfigureTimesheets, Permission::AccessAllUnits])->create();
});

test('an administrator sets the deadline and reminders, which change when timesheets are due', function () {
    $this->actingAs($this->admin)->get(route('admin.timesheet-settings.edit'))->assertInertia(fn (Assert $page) => $page
        ->component('admin/timesheet-settings/Edit')
        ->where('settings.submission_day', 5)
        ->where('example.deadline', '5 December 2026')
    );

    $this->actingAs($this->admin)->put(route('admin.timesheet-settings.update'), ['submission_day' => 10, 'reminder_days' => 2])
        ->assertSessionHasNoErrors();

    expect(SiteSetting::timesheetSchedule())->toBe(['submissionDay' => 10, 'reminderDays' => 2]);
    $this->actingAs($this->admin)->get(route('admin.timesheet-settings.edit'))->assertInertia(fn (Assert $page) => $page
        ->where('example.deadline', '10 December 2026')
    );
});

test('the deadline falls in every month', function () {
    $this->actingAs($this->admin)->put(route('admin.timesheet-settings.update'), ['submission_day' => 29, 'reminder_days' => 3])
        ->assertSessionHasErrors(['submission_day' => 'Choose a day from the 1st to the 28th, so the deadline falls in every month.']);
});

test('the settings page lists who reviews each person, flagging those with nobody, and who finalises', function () {
    $manager = User::factory()->create(['name' => 'Bisi Manager']);
    $reviewer = User::factory()->create(['name' => 'Chidi Reviewer']);
    User::factory()->create(['name' => 'Ada Okon', 'line_manager_id' => $manager->id, 'timesheet_reviewer_id' => $reviewer->id]);
    User::factory()->restrictedAdmin([Permission::FinaliseTimesheets, Permission::AccessAllUnits])->create(['name' => 'Efe Finance']);

    $this->actingAs($this->admin)->get(route('admin.timesheet-settings.edit'))->assertInertia(fn (Assert $page) => $page
        ->where('reviewers.0.name', 'Ada Okon')
        ->where('reviewers.0.reviewer', 'Chidi Reviewer')
        ->where('reviewers.0.isAssigned', true)
        ->where('reviewers.1.name', 'Bisi Manager')
        ->where('reviewers.1.reviewer', null)
        ->where('finalisers', ['Efe Finance'])
    );
});

test('administrators without the permission cannot change the timesheet settings', function () {
    $other = User::factory()->restrictedAdmin([Permission::ReviewAttendance])->create();

    $this->actingAs($other)->get(route('admin.timesheet-settings.edit'))->assertForbidden();
    $this->actingAs($other)->put(route('admin.timesheet-settings.update'), ['submission_day' => 10, 'reminder_days' => 2])->assertForbidden();
});
