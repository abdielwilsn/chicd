<?php

use App\Enums\Permission;
use App\Models\Timesheet;
use App\Models\User;
use App\Models\WorkScheduleException;

beforeEach(function () {
    $this->admin = User::factory()->restrictedAdmin([Permission::ManageWorkingHours, Permission::AccessAllUnits])->create();
    $this->staff = User::factory()->create();
});

test('an administrator sets a staff member\'s own weekly hours', function () {
    $this->actingAs($this->admin)->put(route('admin.staff.working-hours', $this->staff), [
        'uses_organisation_hours' => false,
        'days' => [
            1 => ['works' => false],
            2 => ['works' => true, 'start' => '12:00', 'end' => '20:00'],
            3 => ['works' => false],
            4 => ['works' => true, 'start' => '12:00', 'end' => '20:00'],
            5 => ['works' => false],
            6 => ['works' => true, 'start' => '09:00', 'end' => '13:00'],
            7 => ['works' => false],
        ],
    ])->assertSessionHasNoErrors();

    expect($this->staff->refresh()->weeklySchedule())->toBe([
        1 => null,
        2 => ['start' => '12:00', 'end' => '20:00'],
        3 => null,
        4 => ['start' => '12:00', 'end' => '20:00'],
        5 => null,
        6 => ['start' => '09:00', 'end' => '13:00'],
        7 => null,
    ]);
});

test('a staff member can be returned to the organisation\'s hours', function () {
    $this->staff->forceFill(['work_schedule' => ['6' => ['start' => '09:00', 'end' => '13:00']]])->save();

    $this->actingAs($this->admin)->put(route('admin.staff.working-hours', $this->staff), ['uses_organisation_hours' => true])
        ->assertSessionHasNoErrors();

    expect($this->staff->refresh()->work_schedule)->toBeNull()
        ->and($this->staff->weeklySchedule())->toBe(User::organisationSchedule());
});

test('each day worked needs a start and a different closing time', function () {
    $this->actingAs($this->admin)->put(route('admin.staff.working-hours', $this->staff), [
        'uses_organisation_hours' => false,
        'days' => [1 => ['works' => true, 'start' => '08:00', 'end' => '08:00'], 2 => ['works' => true, 'end' => '16:00']],
    ])->assertSessionHasErrors([
        'days.1.end' => 'The closing time must differ from the start time.',
        'days.2.start' => 'Give a start time for each day worked.',
    ]);
});

test('an administrator changes the hours of a single day and removes the change', function () {
    $this->actingAs($this->admin)->post(route('admin.staff.schedule-exceptions.store', $this->staff), [
        'date' => '2027-01-11',
        'is_day_off' => false,
        'starts_at' => '14:00',
        'ends_at' => '22:00',
        'note' => 'Evening shift',
    ])->assertSessionHasNoErrors();

    $exception = $this->staff->workScheduleExceptions()->sole();
    expect($exception->starts_at)->toBe('14:00')
        ->and($exception->created_by)->toBe($this->admin->id);

    $this->actingAs($this->admin)->post(route('admin.staff.schedule-exceptions.store', $this->staff), [
        'date' => '2027-01-11',
        'is_day_off' => true,
    ])->assertSessionHasNoErrors();

    expect($exception->refresh()->isWorkingDay())->toBeFalse();

    $this->actingAs($this->admin)->delete(route('admin.staff.schedule-exceptions.destroy', [$this->staff, $exception]))->assertRedirect();

    expect(WorkScheduleException::query()->count())->toBe(0);
});

test('a single day\'s hours cannot change in a month whose timesheet is approved', function () {
    Timesheet::factory()->for($this->staff)->approved()->create(['month' => '2026-11-01']);

    $this->actingAs($this->admin)->post(route('admin.staff.schedule-exceptions.store', $this->staff), ['date' => '2026-11-12', 'is_day_off' => true])
        ->assertSessionHasErrors(['date' => 'The timesheet for this month is already approved. Reopen it before changing these hours.']);
});

test('another staff member\'s change cannot be removed through this staff member', function () {
    $exception = WorkScheduleException::factory()->create();

    $this->actingAs($this->admin)->delete(route('admin.staff.schedule-exceptions.destroy', [$this->staff, $exception]))->assertNotFound();
});

test('administrators without the working hours permission cannot change hours', function () {
    $administrator = User::factory()->restrictedAdmin([Permission::ManageStaff, Permission::AccessAllUnits])->create();

    $this->actingAs($administrator)->put(route('admin.staff.working-hours', $this->staff), ['uses_organisation_hours' => true])
        ->assertForbidden();
});
