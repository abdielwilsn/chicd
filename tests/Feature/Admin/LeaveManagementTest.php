<?php

use App\Actions\Requests\BuildRequestTimeline;
use App\Enums\LeaveStatus;
use App\Enums\Permission;
use App\Enums\RequestAction;
use App\Models\LeaveRequest;
use App\Models\PublicHoliday;
use App\Models\RequestEvent;
use App\Models\Timesheet;
use App\Models\User;
use App\Notifications\RequestActivity;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-12-05 10:00:00');
    $this->admin = User::factory()->admin()->create(['name' => 'Zara Admin', 'created_at' => '2026-10-01 09:00:00']);
    $this->approver = User::factory()->restrictedAdmin([Permission::ApproveLeave, Permission::AccessAllUnits])->create(['name' => 'Bassey Approver']);
    $this->manager = User::factory()->create(['name' => 'Grace Manager']);
    $this->staff = User::factory()->create(['name' => 'Ada Okon', 'line_manager_id' => $this->manager->id, 'created_at' => '2026-10-01 09:00:00']);
    $this->leave = LeaveRequest::factory()->for($this->staff)->withOfficer($this->manager)->create(['starts_on' => '2026-11-02', 'ends_on' => '2026-11-06']);
});

/**
 * The request's history as a user sees it.
 *
 * @return list<array<string, mixed>>
 */
function timelineFor(LeaveRequest $leaveRequest, User $viewer): array
{
    return app(BuildRequestTimeline::class)->handle($leaveRequest->fresh(), $viewer);
}

test('a line manager recommends a request and forwards it to an approving officer, who is told', function () {
    Notification::fake();

    $this->actingAs($this->manager)->post(route('reviews.recommend', $this->leave), [
        'recommendation' => 'recommended_approval',
        'officer_id' => $this->approver->id,
        'note' => 'Cover is arranged.',
        'note_visibility' => 'reviewers',
    ])->assertSessionHasNoErrors()->assertRedirect(route('reviews.index'));

    $event = $this->leave->events()->sole();
    expect($this->leave->refresh()->current_officer_id)->toBe($this->approver->id)
        ->and($event->action)->toBe(RequestAction::RecommendedApproval)
        ->and($event->user_id)->toBe($this->manager->id)
        ->and($event->forwarded_to_id)->toBe($this->approver->id);

    Notification::assertSentTo($this->approver, RequestActivity::class, fn (RequestActivity $notification) => $notification->kind === RequestActivity::Assigned);
});

test('a request can only be forwarded to an officer who may review it', function () {
    $colleague = User::factory()->create();

    $this->actingAs($this->manager)->post(route('reviews.recommend', $this->leave), [
        'recommendation' => 'recommended_approval',
        'officer_id' => $colleague->id,
        'note_visibility' => 'reviewers',
    ])->assertSessionHasErrors(['officer_id' => 'This officer cannot review requests of this kind from this staff member.']);

    $this->actingAs($this->manager)->post(route('reviews.recommend', $this->leave), [
        'recommendation' => 'recommended_approval',
        'officer_id' => $this->staff->id,
        'note_visibility' => 'reviewers',
    ])->assertSessionHasErrors('officer_id');
});

test('recommending rejection needs a reason', function () {
    $this->actingAs($this->manager)->post(route('reviews.recommend', $this->leave), [
        'recommendation' => 'recommended_rejection',
        'officer_id' => $this->approver->id,
        'note_visibility' => 'reviewers',
    ])->assertSessionHasErrors(['note' => 'Say why you recommend rejecting the request.']);
});

test('an officer without approval authority cannot give the final decision', function () {
    $this->actingAs($this->manager)->post(route('reviews.decide', $this->leave), ['status' => 'approved'])->assertForbidden();

    expect($this->leave->refresh()->status)->toBe(LeaveStatus::Pending);
});

test('approval authority is set per kind of request', function () {
    $absence = LeaveRequest::factory()->for($this->staff)->absence()->create();

    $this->actingAs($this->approver)->post(route('reviews.decide', $absence), ['status' => 'approved'])->assertForbidden();
});

test('people with no part in a request are told it does not exist', function () {
    $this->actingAs(User::factory()->create())->get(route('reviews.show', $this->leave))->assertNotFound();
});

test('an approving officer approves, the applicant is told, and the days count as leave instead of absence', function () {
    Notification::fake();

    $this->actingAs($this->approver)->post(route('reviews.decide', $this->leave), ['status' => 'approved'])->assertSessionHasNoErrors();

    $this->leave->refresh();
    expect($this->leave->status)->toBe(LeaveStatus::Approved)
        ->and($this->leave->decided_by)->toBe($this->approver->id)
        ->and($this->leave->current_officer_id)->toBeNull();

    Notification::assertSentTo($this->staff, RequestActivity::class, fn (RequestActivity $notification) => $notification->kind === RequestActivity::Decided);

    $this->actingAs($this->admin)->get(route('admin.attendance.index', ['month' => '2026-11']))->assertInertia(fn (Assert $page) => $page
        ->where('staff', fn ($staff) => collect($staff)->firstWhere('id', $this->staff->id)['attendance'] === [
            'workingDays' => 21, 'lateDays' => 0, 'absentDays' => 16, 'leaveDays' => 5,
        ])
    );
});

test('declining needs a note for the staff member', function () {
    $this->actingAs($this->approver)->post(route('reviews.decide', $this->leave), ['status' => 'declined'])
        ->assertSessionHasErrors(['note' => 'Please tell the staff member why their request was declined.']);

    expect($this->leave->refresh()->status)->toBe(LeaveStatus::Pending);
});

test('a request cannot be approved into a month whose timesheet is approved', function () {
    Timesheet::factory()->for($this->staff)->approved()->create(['month' => '2026-11-01']);

    $this->actingAs($this->approver)->post(route('reviews.decide', $this->leave), ['status' => 'approved'])
        ->assertSessionHasErrors(['status' => 'The timesheet for this month is already approved. Reopen it before approving this request.']);
});

test('a decided request cannot be decided again', function () {
    $this->leave->forceFill(['status' => LeaveStatus::Approved])->save();

    $this->actingAs($this->approver)->post(route('reviews.decide', $this->leave), ['status' => 'declined', 'note' => 'Changed my mind'])
        ->assertForbidden();
});

test('the applicant follows progress without seeing a recommendation meant for reviewing officers', function () {
    $this->actingAs($this->manager)->post(route('reviews.recommend', $this->leave), [
        'recommendation' => 'recommended_rejection',
        'officer_id' => $this->approver->id,
        'note' => 'Confidential: performance concerns.',
        'note_visibility' => 'reviewers',
    ]);

    $applicantView = timelineFor($this->leave, $this->staff);
    expect($applicantView)->toHaveCount(1)
        ->and($applicantView[0]['label'])->toBe('Reviewed and forwarded')
        ->and($applicantView[0]['forwardedTo'])->toBe('Bassey Approver')
        ->and($applicantView[0]['body'])->toBeNull()
        ->and(json_encode($applicantView))->not->toContain('performance', 'rejection');

    $approverView = timelineFor($this->leave, $this->approver);
    expect($approverView[0]['label'])->toBe('Recommended for rejection')
        ->and($approverView[0]['body'])->toBe('Confidential: performance concerns.');

    $this->actingAs($this->staff)->get(route('leave.show', $this->leave))->assertInertia(fn (Assert $page) => $page
        ->where('timeline.0.body', null)
        ->where('timeline.0.isRestricted', true)
    );
});

test('comments are seen only by the parties chosen, and only they are told about them', function () {
    Notification::fake();
    $this->leave->forceFill(['current_officer_id' => $this->approver->id])->save();
    $hr = User::factory()->restrictedAdmin([Permission::ApproveLeave, Permission::AccessAllUnits])->create();

    $comment = fn (string $body, string $visibility, array $extra = []) => $this->actingAs($this->approver)
        ->post(route('reviews.comments.store', $this->leave), ['body' => $body, 'visibility' => $visibility, ...$extra])
        ->assertSessionHasNoErrors();

    $comment('For reviewers', 'reviewers');
    $comment('For the applicant', 'applicant');
    $comment('For HR only', 'selected', ['recipient_ids' => [$hr->id]]);
    $comment('For everyone', 'all');

    $bodies = fn (User $viewer): array => collect(timelineFor($this->leave, $viewer))->pluck('body')->filter()->values()->all();

    expect($bodies($this->staff))->toBe(['For the applicant', 'For everyone'])
        ->and($bodies($this->manager))->toBe(['For reviewers', 'For everyone'])
        ->and($bodies($hr))->toBe(['For reviewers', 'For HR only', 'For everyone'])
        ->and($bodies($this->approver))->toBe(['For reviewers', 'For the applicant', 'For HR only', 'For everyone']);

    Notification::assertSentToTimes($this->staff, RequestActivity::class, 2);
    Notification::assertSentToTimes($hr, RequestActivity::class, 1);
    Notification::assertNotSentTo($this->approver, RequestActivity::class);
});

test('an officer asks the applicant for clarification, the applicant is asked to respond, and replies', function () {
    Notification::fake();

    $this->actingAs($this->manager)->post(route('reviews.comments.store', $this->leave), [
        'body' => 'Who will cover your classes?',
        'visibility' => 'applicant',
        'is_clarification' => true,
    ])->assertSessionHasNoErrors();

    $clarification = RequestEvent::query()->sole();
    expect($clarification->action)->toBe(RequestAction::ClarificationRequested)
        ->and($clarification->response_required)->toBeTrue()
        ->and($clarification->allows_replies)->toBeTrue();

    Notification::assertSentTo($this->staff, RequestActivity::class, fn (RequestActivity $notification) => $notification->kind === RequestActivity::ResponseRequested);

    $this->actingAs($this->staff)->post(route('requests.replies.store', [$this->leave, $clarification]), ['body' => 'Emem will cover them.'])
        ->assertSessionHasNoErrors();

    expect($clarification->refresh()->responded_at)->not->toBeNull();
    Notification::assertSentTo($this->manager, RequestActivity::class, fn (RequestActivity $notification) => $notification->kind === RequestActivity::Replied);
});

test('a clarification request must be addressed to someone', function () {
    $this->actingAs($this->manager)->post(route('reviews.comments.store', $this->leave), [
        'body' => 'Please explain.',
        'visibility' => 'all',
        'is_clarification' => true,
    ])->assertSessionHasErrors('visibility');
});

test('a response can only be required from someone the comment is addressed to', function () {
    $this->actingAs($this->manager)->post(route('reviews.comments.store', $this->leave), [
        'body' => 'Please explain.',
        'visibility' => 'reviewers',
        'response_required' => true,
    ])->assertSessionHasErrors(['response_required' => 'A response can only be required from the applicant, the recommending officer or selected officers.']);
});

test('nobody can reply to a comment that does not allow replies, or one they cannot see', function () {
    $this->actingAs($this->manager)->post(route('reviews.comments.store', $this->leave), ['body' => 'Noted.', 'visibility' => 'all']);
    $closed = RequestEvent::query()->sole();

    $this->actingAs($this->staff)->post(route('requests.replies.store', [$this->leave, $closed]), ['body' => 'Thanks'])->assertForbidden();

    $this->actingAs($this->manager)->post(route('reviews.comments.store', $this->leave), ['body' => 'Hidden', 'visibility' => 'reviewers', 'allows_replies' => true]);
    $hidden = RequestEvent::query()->latest('id')->first();

    $this->actingAs($this->staff)->post(route('requests.replies.store', [$this->leave, $hidden]), ['body' => 'Peek'])->assertNotFound();
});

test('administrators who download reports get the request history of the staff they reach', function () {
    $reporter = User::factory()->restrictedAdmin([Permission::DownloadReports, Permission::AccessAllUnits])->create();
    $this->leave->update(['type' => 'other', 'custom_type' => 'Conference attendance']);
    LeaveRequest::factory()->absence()->create(['reason' => 'Family emergency']);

    $response = $this->actingAs($reporter)->get(route('admin.requests.export', ['format' => 'csv', 'staff_ids' => [$this->staff->id]]));

    $response->assertOk();
    expect($response->streamedContent())->toContain('Ada Okon', 'Conference attendance')
        ->not->toContain('Absence');

    $this->actingAs($this->manager)->get(route('admin.requests.export', ['format' => 'csv']))->assertForbidden();
});

test('admins add and remove public holidays', function () {
    $this->actingAs($this->admin)->post(route('admin.holidays.store'), ['date' => '2026-12-25', 'name' => 'Christmas Day'])
        ->assertSessionHasNoErrors();

    $holiday = PublicHoliday::sole();
    expect($holiday->date->toDateString())->toBe('2026-12-25');

    $this->actingAs($this->admin)->post(route('admin.holidays.store'), ['date' => '2026-12-25', 'name' => 'Again'])
        ->assertSessionHasErrors(['date' => 'This day is already a public holiday.']);

    $this->actingAs($this->admin)->delete(route('admin.holidays.destroy', $holiday))->assertRedirect();
    $this->assertModelMissing($holiday);
});
