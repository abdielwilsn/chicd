<?php

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\RequestAction;
use App\Enums\RequestCategory;
use App\Models\LeaveRequest;
use App\Models\Timesheet;
use App\Models\User;
use App\Notifications\RequestActivity;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-11-23 10:00:00');
    $this->manager = User::factory()->create(['name' => 'Grace Etim']);
    $this->staff = User::factory()->create(['line_manager_id' => $this->manager->id]);
});

test('guests cannot make requests', function () {
    $this->post(route('leave.store'), [])->assertRedirect(route('login'));
});

test('staff apply for leave, which goes to their line manager, who is told', function () {
    Notification::fake();

    $this->actingAs($this->staff)->post(route('leave.store'), [
        'category' => 'leave',
        'type' => 'annual',
        'starts_on' => '2026-12-07',
        'ends_on' => '2026-12-11',
        'reason' => 'Family visit',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $leave = LeaveRequest::sole();
    expect($leave->user_id)->toBe($this->staff->id)
        ->and($leave->category)->toBe(RequestCategory::Leave)
        ->and($leave->type)->toBe(LeaveType::Annual)
        ->and($leave->status)->toBe(LeaveStatus::Pending)
        ->and($leave->current_officer_id)->toBe($this->manager->id)
        ->and($leave->events()->sole()->action)->toBe(RequestAction::Submitted);

    Notification::assertSentTo($this->manager, RequestActivity::class, fn (RequestActivity $notification) => $notification->kind === RequestActivity::Assigned);

    $this->actingAs($this->staff)->get(route('leave.index'))->assertInertia(fn (Assert $page) => $page
        ->component('leave/Index')
        ->where('leaveRequests.0.dates', 'Mon 7 Dec – Fri 11 Dec 2026')
        ->where('leaveRequests.0.status', 'pending')
        ->where('leaveRequests.0.current_officer', 'Grace Etim')
    );
});

test('leave of the "Other" type must be named, and the name is its type', function () {
    $request = ['category' => 'leave', 'type' => 'other', 'starts_on' => '2026-12-07', 'ends_on' => '2026-12-08'];

    $this->actingAs($this->staff)->post(route('leave.store'), $request)
        ->assertSessionHasErrors(['custom_type' => 'Name the type of leave, for example "Conference attendance" or "Examination leave".']);

    $this->actingAs($this->staff)->post(route('leave.store'), [...$request, 'custom_type' => '  Conference   attendance '])
        ->assertSessionHasNoErrors();

    $leave = LeaveRequest::sole();
    expect($leave->custom_type)->toBe('Conference attendance')
        ->and($leave->typeLabel())->toBe('Conference attendance');
});

test('staff ask for permission for part of a day, with a reason', function () {
    $this->actingAs($this->staff)->post(route('leave.store'), [
        'category' => 'permission',
        'starts_on' => '2026-12-07',
        'starts_at_time' => '12:00',
        'ends_at_time' => '10:00',
    ])->assertSessionHasErrors([
        'ends_at_time' => 'The time you will be back must be after the time you leave.',
        'reason' => 'Please give a reason for the request.',
    ]);

    $this->actingAs($this->staff)->post(route('leave.store'), [
        'category' => 'permission',
        'starts_on' => '2026-12-07',
        'starts_at_time' => '10:00',
        'ends_at_time' => '12:00',
        'reason' => 'Hospital appointment',
    ])->assertSessionHasNoErrors();

    $permission = LeaveRequest::sole();
    expect($permission->category)->toBe(RequestCategory::Permission)
        ->and($permission->ends_on->toDateString())->toBe('2026-12-07')
        ->and($permission->typeLabel())->toBe('Permission (10:00–12:00)');
});

test('requests cannot end before they start', function () {
    $this->actingAs($this->staff)->post(route('leave.store'), [
        'category' => 'leave',
        'type' => 'annual',
        'starts_on' => '2026-12-11',
        'ends_on' => '2026-12-07',
    ])->assertSessionHasErrors(['ends_on' => 'The last day cannot be before the first day.']);
});

test('leave cannot overlap leave or an absence already requested or approved', function () {
    LeaveRequest::factory()->for($this->staff)->absence()->approved()->create(['starts_on' => '2026-12-07', 'ends_on' => '2026-12-11']);

    $this->actingAs($this->staff)->post(route('leave.store'), [
        'category' => 'leave',
        'type' => 'sick',
        'starts_on' => '2026-12-11',
        'ends_on' => '2026-12-14',
    ])->assertSessionHasErrors(['starts_on' => 'You already have leave or an absence requested or approved for some of these days.']);
});

test('requests cannot be made in a month whose timesheet is approved', function () {
    Timesheet::factory()->for($this->staff)->approved()->create(['month' => '2026-10-01']);

    $this->actingAs($this->staff)->post(route('leave.store'), [
        'category' => 'absence',
        'starts_on' => '2026-10-28',
        'ends_on' => '2026-11-02',
        'reason' => 'Family emergency',
    ])->assertSessionHasErrors(['starts_on' => 'Your timesheet for this month is already approved. Ask an admin to reopen it first.']);
});

test('staff cancel a request that has not been decided', function () {
    $leave = LeaveRequest::factory()->for($this->staff)->withOfficer($this->manager)->create();

    $this->actingAs($this->staff)->delete(route('leave.cancel', $leave))->assertRedirect();

    $leave->refresh();
    expect($leave->status)->toBe(LeaveStatus::Cancelled)
        ->and($leave->current_officer_id)->toBeNull()
        ->and($leave->events()->sole()->action)->toBe(RequestAction::Cancelled);
});

test('staff cannot cancel a request that has been decided', function () {
    $leave = LeaveRequest::factory()->for($this->staff)->approved()->create();

    $this->actingAs($this->staff)->delete(route('leave.cancel', $leave))->assertConflict();

    expect($leave->refresh()->status)->toBe(LeaveStatus::Approved);
});

test('staff cannot cancel or open another person\'s request', function () {
    $leave = LeaveRequest::factory()->create();

    $this->actingAs($this->staff)->delete(route('leave.cancel', $leave))->assertNotFound();
    $this->actingAs($this->staff)->get(route('leave.show', $leave))->assertNotFound();
    $this->actingAs($this->staff)->get(route('leave.decision', $leave))->assertNotFound();

    expect($leave->refresh()->status)->toBe(LeaveStatus::Pending);
});

test('staff download the official record of a decided request', function () {
    $this->staff->update(['name' => 'Ada Okon']);
    $leave = LeaveRequest::factory()->for($this->staff)->approved()->create(['decided_by' => $this->manager->id]);

    $response = $this->actingAs($this->staff)->get(route('leave.decision', $leave));

    $response->assertOk()->assertDownload(sprintf('chicd-leave-decision-%s.pdf', $leave->reference()));
});

test('there is no decision record while a request is under review', function () {
    $leave = LeaveRequest::factory()->for($this->staff)->create();

    $this->actingAs($this->staff)->get(route('leave.decision', $leave))->assertNotFound();
});

test('staff download their own request history as a spreadsheet, and only their own', function () {
    LeaveRequest::factory()->for($this->staff)->approved()->create(['type' => LeaveType::Other, 'custom_type' => 'Study leave']);
    LeaveRequest::factory()->create(['type' => LeaveType::Other, 'custom_type' => 'Someone else\'s leave']);

    $response = $this->actingAs($this->staff)->get(route('leave.history', 'csv'));

    $response->assertOk()->assertDownload();
    expect($response->streamedContent())->toContain('Study leave')
        ->not->toContain('Someone else');
});
