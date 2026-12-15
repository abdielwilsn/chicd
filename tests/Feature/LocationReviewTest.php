<?php

use App\Actions\Timesheets\BuildMonthlyTimesheet;
use App\Actions\Timesheets\SummariseAttendance;
use App\Enums\Permission;
use App\Enums\TimesheetStatus;
use App\Models\Office;
use App\Models\OfficeAttendance;
use App\Models\Timesheet;
use App\Models\User;
use App\Notifications\LocationReviewActivity;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-18 16:00:00', 'Africa/Lagos'));
    $this->office = Office::factory()->create(['latitude' => 5.0377, 'longitude' => 7.9128, 'geofence_radius_metres' => 100]);
    $this->supervisor = User::factory()->create(['name' => 'Sam Supervisor']);
    $this->member = User::factory()->create([
        'name' => 'Ada Okon',
        'supervisor_id' => $this->supervisor->id,
        'created_at' => '2026-11-01 00:00:00',
    ]);
});

/**
 * A clocked-out office session on 18 November 2026, 08:00 to 16:00 Lagos
 * time, clocked in outside the approved location.
 *
 * @param  array<string, mixed>  $attributes
 */
function flaggedSession(User $member, Office $office, array $attributes = []): OfficeAttendance
{
    return OfficeAttendance::factory()->for($member)->for($office)->clockedOut()->create([
        'clocked_in_at' => CarbonImmutable::parse('2026-11-18 08:00:00', 'Africa/Lagos')->utc(),
        'clocked_out_at' => CarbonImmutable::parse('2026-11-18 16:00:00', 'Africa/Lagos')->utc(),
        'clock_in_latitude' => 5.0400,
        'clock_in_distance_metres' => 256,
        'clocked_in_within_geofence' => false,
        ...$attributes,
    ]);
}

test('staff can clock in outside an approved location, and the session is flagged', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-18 08:00:00', 'Africa/Lagos'));

    $this->actingAs($this->member)->post(route('office-attendances.store'), ['latitude' => 5.0400, 'longitude' => 7.9128, 'accuracy' => 30])
        ->assertSessionHasNoErrors();

    $attendance = OfficeAttendance::sole();
    expect($attendance->isFlagged())->toBeTrue()
        ->and($attendance->locationReviewStatus())->toBe('open')
        ->and($attendance->countsTowardsAttendance())->toBeFalse();
});

test('the supervisor is asked to review a flagged session when the staff member clocks out', function () {
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-11-18 08:00:00', 'Africa/Lagos'));
    $this->actingAs($this->member)->post(route('office-attendances.store'), ['latitude' => 5.0400, 'longitude' => 7.9128]);
    $attendance = OfficeAttendance::sole();

    $this->travelTo(CarbonImmutable::parse('2026-11-18 16:00:00', 'Africa/Lagos'));
    $this->actingAs($this->member)->patch(route('office-attendances.update', $attendance), ['latitude' => 5.0377, 'longitude' => 7.9128])
        ->assertSessionHasNoErrors();

    expect($attendance->refresh()->awaitsLocationReview())->toBeTrue();
    Notification::assertSentTo($this->supervisor, LocationReviewActivity::class, fn (LocationReviewActivity $notification) => $notification->kind === LocationReviewActivity::Needed);
});

test('a flagged session does not count towards attendance until the supervisor approves it', function () {
    $attendance = flaggedSession($this->member, $this->office);
    $month = CarbonImmutable::parse('2026-11-01', 'Africa/Lagos');

    $timesheet = app(BuildMonthlyTimesheet::class)->handle($this->member, $month);
    $summary = app(SummariseAttendance::class)->handle($this->member, $month, $timesheet);
    expect($timesheet['totals']['daysWorked'])->toBe(0)
        ->and($timesheet['totals']['officeMinutes'])->toBe(0)
        ->and($timesheet['totals']['awaitingLocationReview'])->toBe(1)
        ->and(collect($summary['absentDays'])->pluck('date'))->not->toContain('2026-11-18');

    $this->actingAs($this->supervisor)->patch(route('location-reviews.update', $attendance), ['decision' => 'approve'])
        ->assertSessionHasNoErrors();

    $attendance->refresh();
    expect($attendance->location_approved)->toBeTrue()
        ->and($attendance->location_reviewed_by)->toBe($this->supervisor->id);

    $timesheet = app(BuildMonthlyTimesheet::class)->handle($this->member, $month);
    expect($timesheet['totals']['daysWorked'])->toBe(1)
        ->and($timesheet['totals']['officeMinutes'])->toBe(480)
        ->and($timesheet['totals']['awaitingLocationReview'])->toBe(0);
});

test('an unapproved flagged session leaves a past working day absent', function () {
    flaggedSession($this->member, $this->office, [
        'clocked_in_at' => CarbonImmutable::parse('2026-11-17 08:00:00', 'Africa/Lagos')->utc(),
        'clocked_out_at' => CarbonImmutable::parse('2026-11-17 16:00:00', 'Africa/Lagos')->utc(),
    ]);
    $month = CarbonImmutable::parse('2026-11-01', 'Africa/Lagos');

    $summary = app(SummariseAttendance::class)->handle($this->member, $month, app(BuildMonthlyTimesheet::class)->handle($this->member, $month));

    expect(collect($summary['absentDays'])->pluck('date'))->toContain('2026-11-17');
});

test('a declined session needs a reason, does not count, and the staff member is told', function () {
    Notification::fake();
    $attendance = flaggedSession($this->member, $this->office);

    $this->actingAs($this->supervisor)->patch(route('location-reviews.update', $attendance), ['decision' => 'decline'])
        ->assertSessionHasErrors(['note' => 'Say why it is declined. The staff member will see this.']);

    $this->actingAs($this->supervisor)->patch(route('location-reviews.update', $attendance), ['decision' => 'decline', 'note' => 'Not on an approved visit.'])
        ->assertSessionHasNoErrors();

    $attendance->refresh();
    expect($attendance->location_approved)->toBeFalse()
        ->and($attendance->countsTowardsAttendance())->toBeFalse()
        ->and($attendance->location_review_note)->toBe('Not on an approved visit.')
        ->and($attendance->recordChanges()->sole()->action)->toBe('location declined');
    Notification::assertSentTo($this->member, LocationReviewActivity::class, fn (LocationReviewActivity $notification) => $notification->kind === LocationReviewActivity::Declined);
});

test('only the supervisor or someone who reviews the staff member\'s timesheets can review their flagged sessions', function () {
    $attendance = flaggedSession($this->member, $this->office);

    $this->actingAs(User::factory()->create())->patch(route('location-reviews.update', $attendance), ['decision' => 'approve'])->assertForbidden();
    $this->actingAs($this->member)->patch(route('location-reviews.update', $attendance), ['decision' => 'approve'])->assertForbidden();

    $lineManager = User::factory()->create();
    $this->member->forceFill(['line_manager_id' => $lineManager->id])->save();
    $this->actingAs($lineManager)->patch(route('location-reviews.update', $attendance), ['decision' => 'approve'])->assertSessionHasNoErrors();

    expect($attendance->refresh()->location_approved)->toBeTrue();
});

test('a session is reviewed only once', function () {
    $attendance = flaggedSession($this->member, $this->office, ['location_approved' => true]);

    $this->actingAs($this->supervisor)->patch(route('location-reviews.update', $attendance), ['decision' => 'decline', 'note' => 'Changed my mind.'])
        ->assertSessionHasErrors(['review' => 'This clock-in has already been reviewed or is not flagged.']);
});

test('the review page lists the supervisor\'s flagged sessions and the sidebar counts them', function () {
    flaggedSession($this->member, $this->office);
    flaggedSession(User::factory()->create(), $this->office);

    $this->actingAs($this->supervisor)->get(route('location-reviews.index'))->assertInertia(fn (Assert $page) => $page
        ->component('location-reviews/Index')
        ->has('awaiting', 1)
        ->where('awaiting.0.staff.name', 'Ada Okon')
        ->where('awaiting.0.location_review', 'awaiting')
        ->where('auth.reviewsLocations', true)
        ->where('auth.locationReviewsWithMe', 1)
    );

    $admin = User::factory()->restrictedAdmin([Permission::ReviewAttendance, Permission::AccessAllUnits])->create();
    $this->actingAs($admin)->get(route('location-reviews.index'))->assertInertia(fn (Assert $page) => $page->has('awaiting', 2));
});

test('a timesheet cannot be approved while a flagged session awaits review', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 09:00:00', 'Africa/Lagos'));
    $reviewer = User::factory()->create();
    $this->member->forceFill(['line_manager_id' => $reviewer->id])->save();
    flaggedSession($this->member, $this->office);

    $this->actingAs($reviewer)->post(route('timesheet-reviews.approve', [$this->member, '2026-11']))
        ->assertSessionHasErrors(['approval' => 'One clock-in outside an approved location is waiting for review.']);
});

test('a flagged session in a month already approved cannot be reviewed', function () {
    $attendance = flaggedSession($this->member, $this->office);
    (new Timesheet)->forceFill(['user_id' => $this->member->id, 'month' => '2026-11-01', 'status' => TimesheetStatus::Approved])->save();

    $this->actingAs($this->supervisor)->patch(route('location-reviews.update', $attendance), ['decision' => 'approve'])
        ->assertSessionHasErrors(['review' => 'This month\'s timesheet is already approved. Ask an administrator to reopen it first.']);
});
