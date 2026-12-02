<?php

use App\Enums\Permission;
use App\Enums\TimesheetStatus;
use App\Models\OfficeAttendance;
use App\Models\Timesheet;
use App\Models\User;
use App\Notifications\TimesheetActivity;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-12-03 10:00:00');
    Notification::fake();

    $this->manager = User::factory()->create(['name' => 'Bisi Manager']);
    $this->staff = User::factory()->create(['name' => 'Ada Okon', 'line_manager_id' => $this->manager->id]);
    $this->month = ['user' => $this->staff, 'month' => '2026-11'];

    OfficeAttendance::factory()->for($this->staff)->clockedOut()->create(['clocked_in_at' => '2026-11-17 07:00:00', 'clocked_out_at' => '2026-11-17 15:00:00']);
});

test('a line manager sees the timesheets of the staff they manage, and no one else\'s', function () {
    $other = User::factory()->create(['name' => 'Chidi Other']);
    Timesheet::factory()->for($this->staff)->approved()->create(['month' => '2026-11-01']);

    $this->actingAs($this->manager)->get(route('timesheet-reviews.index'))->assertInertia(fn (Assert $page) => $page
        ->component('timesheet-reviews/Index')
        ->where('month', '2026-11')
        ->has('staff', 1)
        ->where('staff.0.name', 'Ada Okon')
        ->where('staff.0.status', 'approved')
        ->where('approvedCount', 1)
    );

    $this->actingAs($this->manager)->get(route('timesheet-reviews.show', $this->month))->assertOk();
    $this->actingAs($this->manager)->get(route('timesheet-reviews.show', ['user' => $other, 'month' => '2026-11']))->assertForbidden();
    $this->actingAs($this->manager)->post(route('timesheet-reviews.approve', ['user' => $other, 'month' => '2026-11']))->assertForbidden();
});

test('an assigned timesheet reviewer takes over from the line manager', function () {
    $reviewer = User::factory()->create();
    $this->staff->forceFill(['timesheet_reviewer_id' => $reviewer->id])->save();

    $this->actingAs($this->manager)->post(route('timesheet-reviews.approve', $this->month))->assertForbidden();
    $this->actingAs($reviewer)->post(route('timesheet-reviews.approve', $this->month))->assertSessionHasNoErrors();

    expect(Timesheet::sole()->approved_by)->toBe($reviewer->id);
});

test('nobody reviews their own timesheet, administrators included', function () {
    $admin = User::factory()->admin()->create();
    OfficeAttendance::factory()->for($admin)->clockedOut()->create(['clocked_in_at' => '2026-11-17 07:00:00', 'clocked_out_at' => '2026-11-17 15:00:00']);

    $this->actingAs($admin)->post(route('admin.timesheets.approve', ['user' => $admin, 'month' => '2026-11']))->assertForbidden();

    expect(Timesheet::count())->toBe(0);
});

test('a reviewer returns a timesheet with a note, which the staff member sees and is told about', function () {
    $this->actingAs($this->manager)->post(route('timesheet-reviews.return', $this->month), ['note' => ''])
        ->assertSessionHasErrors(['note' => 'Say what needs correcting. The staff member sees this note.']);

    $this->actingAs($this->manager)->post(route('timesheet-reviews.return', $this->month), ['note' => 'The field visit on the 14th is missing.'])
        ->assertSessionHasNoErrors();

    $timesheet = Timesheet::sole();
    expect($timesheet->status)->toBe(TimesheetStatus::Returned)
        ->and($timesheet->returned_by)->toBe($this->manager->id)
        ->and($timesheet->recordChanges()->sole()->action)->toBe('returned');

    Notification::assertSentTo($this->staff, TimesheetActivity::class, fn (TimesheetActivity $notification) => $notification->kind === TimesheetActivity::Returned);

    $this->actingAs($this->staff)->get(route('attendance.index', ['month' => '2026-11']))->assertInertia(fn (Assert $page) => $page
        ->where('timesheet.status', 'returned')
        ->where('timesheet.label', 'Returned for correction')
        ->where('timesheet.returnNote', 'The field visit on the 14th is missing.')
        ->where('timesheet.returnedBy', 'Bisi Manager')
    );
});

test('the staff member sends a returned timesheet back, and the reviewer is told', function () {
    $timesheet = Timesheet::factory()->for($this->staff)->returned()->create(['month' => '2026-11-01']);

    $this->actingAs($this->staff)->post(route('attendance.timesheet.resubmit', '2026-11'))->assertSessionHasNoErrors();

    expect($timesheet->fresh()->status)->toBe(TimesheetStatus::Pending);
    Notification::assertSentTo($this->manager, TimesheetActivity::class, fn (TimesheetActivity $notification) => $notification->kind === TimesheetActivity::Resubmitted);

    $this->actingAs($this->staff)->post(route('attendance.timesheet.resubmit', '2026-11'))
        ->assertSessionHasErrors(['approval' => 'Only a timesheet returned for correction can be sent back for review.']);
});

test('a timesheet cannot be returned once it is approved', function () {
    Timesheet::factory()->for($this->staff)->approved()->create(['month' => '2026-11-01']);

    $this->actingAs($this->manager)->post(route('timesheet-reviews.return', $this->month), ['note' => 'Something'])
        ->assertSessionHasErrors(['approval' => 'This timesheet can only be returned while it is pending review.']);

    Notification::assertNothingSent();
});

test('a returned timesheet stays open for corrections', function () {
    $admin = User::factory()->admin()->create();
    Timesheet::factory()->for($this->staff)->returned()->create(['month' => '2026-11-01']);

    $this->actingAs($admin)->patch(route('admin.office-attendances.update', OfficeAttendance::sole()), [
        'clocked_in_at' => '2026-11-17T08:00',
        'clocked_out_at' => '2026-11-17T17:00',
        'reason' => 'Left later than recorded.',
    ])->assertSessionHasNoErrors();
});

test('a reviewer submits all their approved timesheets at once, and the finalisers are told once', function () {
    $finaliser = User::factory()->restrictedAdmin([Permission::FinaliseTimesheets, Permission::AccessAllUnits])->create();
    $outsider = User::factory()->restrictedAdmin([Permission::ReviewAttendance])->create();
    $colleague = User::factory()->create(['line_manager_id' => $this->manager->id]);
    $notMine = User::factory()->create();
    Timesheet::factory()->for($this->staff)->approved()->create(['month' => '2026-11-01']);
    Timesheet::factory()->for($colleague)->approved()->create(['month' => '2026-11-01']);
    $pending = Timesheet::factory()->for(User::factory()->create(['line_manager_id' => $this->manager->id]))->create(['month' => '2026-11-01']);
    $otherTeam = Timesheet::factory()->for($notMine)->approved()->create(['month' => '2026-11-01']);

    $this->actingAs($this->manager)->post(route('timesheet-reviews.submit-all', '2026-11'))->assertSessionHasNoErrors();

    expect(Timesheet::query()->where('status', TimesheetStatus::Submitted)->pluck('user_id')->sort()->values()->all())->toBe([$this->staff->id, $colleague->id])
        ->and($pending->fresh()->status)->toBe(TimesheetStatus::Pending)
        ->and($otherTeam->fresh()->status)->toBe(TimesheetStatus::Approved)
        ->and(Timesheet::query()->where('user_id', $this->staff->id)->sole()->submitted_by)->toBe($this->manager->id);

    Notification::assertSentToTimes($finaliser, TimesheetActivity::class, 1);
    Notification::assertSentTo($finaliser, TimesheetActivity::class, fn (TimesheetActivity $notification) => $notification->kind === TimesheetActivity::Submitted && $notification->count === 2);
    Notification::assertNotSentTo($outsider, TimesheetActivity::class);
});

test('only an administrator who finalises timesheets can finalise them', function () {
    $reviewer = User::factory()->restrictedAdmin([Permission::ReviewAttendance, Permission::AccessAllUnits])->create();
    $finaliser = User::factory()->restrictedAdmin([Permission::FinaliseTimesheets, Permission::AccessAllUnits])->create();
    $timesheet = Timesheet::factory()->for($this->staff)->submitted()->create(['month' => '2026-11-01']);

    $this->actingAs($reviewer)->post(route('admin.timesheets.finalise', $this->month))->assertForbidden();
    $this->actingAs($finaliser)->post(route('admin.timesheets.finalise', $this->month))->assertSessionHasNoErrors();

    $timesheet->refresh();
    expect($timesheet->status)->toBe(TimesheetStatus::Finalised)
        ->and($timesheet->finalised_by)->toBe($finaliser->id)
        ->and($timesheet->recordChanges()->sole()->action)->toBe('finalised');
});

test('an approved timesheet must be submitted before it can be finalised', function () {
    $finaliser = User::factory()->restrictedAdmin([Permission::FinaliseTimesheets, Permission::AccessAllUnits])->create();
    Timesheet::factory()->for($this->staff)->approved()->create(['month' => '2026-11-01']);

    $this->actingAs($finaliser)->post(route('admin.timesheets.finalise', $this->month))
        ->assertSessionHasErrors(['approval' => 'Only a submitted timesheet can be finalised.']);
});

test('finalising the month finalises only the submitted timesheets', function () {
    $finaliser = User::factory()->restrictedAdmin([Permission::FinaliseTimesheets, Permission::AccessAllUnits])->create();
    $submitted = Timesheet::factory()->submitted()->count(2)->create(['month' => '2026-11-01']);
    $approved = Timesheet::factory()->approved()->create(['month' => '2026-11-01']);

    $this->actingAs($finaliser)->post(route('admin.timesheets.finalise-all', '2026-11'))->assertSessionHasNoErrors();

    expect($submitted->map(fn (Timesheet $timesheet) => $timesheet->fresh()->status)->unique()->all())->toBe([TimesheetStatus::Finalised])
        ->and($approved->fresh()->status)->toBe(TimesheetStatus::Approved);
});

test('pay cannot be approved until the timesheet is finalised', function (string $state) {
    $admin = User::factory()->admin()->create();
    $this->staff->forceFill(['monthly_salary' => 15_000_000])->save();
    Timesheet::factory()->for($this->staff)->{$state}()->create(['month' => '2026-11-01']);

    $this->actingAs($admin)->post(route('admin.payroll.approve', $this->month))
        ->assertSessionHasErrors(['payroll' => 'The timesheet for this month is not finalised yet.']);
})->with(['approved', 'submitted']);

test('a finalised timesheet can only be reopened by an administrator who finalises, and is cleared back to pending', function () {
    $reviewer = User::factory()->restrictedAdmin([Permission::ReviewAttendance, Permission::AccessAllUnits])->create();
    $finaliser = User::factory()->restrictedAdmin([Permission::FinaliseTimesheets, Permission::AccessAllUnits])->create();
    $timesheet = Timesheet::factory()->for($this->staff)->finalised()->create(['month' => '2026-11-01']);

    $this->actingAs($reviewer)->delete(route('admin.timesheets.reopen', $this->month), ['reason' => 'A missing day'])->assertForbidden();
    $this->actingAs($finaliser)->delete(route('admin.timesheets.reopen', $this->month), ['reason' => 'A missing day'])->assertSessionHasNoErrors();

    $timesheet->refresh();
    expect($timesheet->status)->toBe(TimesheetStatus::Pending)
        ->and($timesheet->approved_by)->toBeNull()
        ->and($timesheet->submitted_by)->toBeNull()
        ->and($timesheet->finalised_by)->toBeNull()
        ->and($timesheet->recordChanges()->sole()->reason)->toBe('A missing day');
});

test('a submitted timesheet can be reopened by an administrator who reviews attendance', function () {
    $reviewer = User::factory()->restrictedAdmin([Permission::ReviewAttendance, Permission::AccessAllUnits])->create();
    $timesheet = Timesheet::factory()->for($this->staff)->submitted()->create(['month' => '2026-11-01']);

    $this->actingAs($reviewer)->delete(route('admin.timesheets.reopen', $this->month), ['reason' => 'A missing day'])->assertSessionHasNoErrors();

    expect($timesheet->fresh()->status)->toBe(TimesheetStatus::Pending);
});

test('the sidebar shows timesheet reviews only to reviewing officers', function () {
    $this->actingAs($this->manager)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('auth.reviewsTimesheets', true));
    $this->actingAs($this->staff)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('auth.reviewsTimesheets', false));
});
