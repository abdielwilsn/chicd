<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewLocationRequest;
use App\Http\Resources\AdminOfficeAttendanceResource;
use App\Models\OfficeAttendance;
use App\Models\Timesheet;
use App\Models\User;
use App\Notifications\LocationReviewActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Office sessions clocked outside an approved location. They are recorded
 * and flagged, and count towards attendance only once the staff member's
 * supervisor, or whoever reviews their timesheets, approves them.
 */
class LocationReviewController extends Controller
{
    /**
     * The flagged sessions waiting for the user's review, oldest first, and
     * the ones reviewed in the last 60 days.
     */
    public function index(Request $request): Response
    {
        $officer = $request->user();
        $staff = fn ($query) => $query->locationsReviewedBy($officer);
        $row = fn (OfficeAttendance $attendance): array => [
            ...AdminOfficeAttendanceResource::make($attendance)->resolve(),
            'staff' => ['id' => $attendance->user->id, 'name' => $attendance->user->name],
        ];

        return Inertia::render('location-reviews/Index', [
            'awaiting' => OfficeAttendance::query()->awaitingLocationReview()->whereHas('user', $staff)
                ->with(['user:id,name', 'office'])
                ->oldest('clocked_in_at')
                ->get()
                ->map($row),
            'reviewed' => OfficeAttendance::query()->whereNotNull('location_reviewed_at')->where('location_reviewed_at', '>=', now()->subDays(60))->whereHas('user', $staff)
                ->with(['user:id,name', 'office', 'locationReviewer:id,name'])
                ->latest('location_reviewed_at')
                ->limit(50)
                ->get()
                ->map($row),
        ]);
    }

    /**
     * Approve a flagged session, so it counts towards attendance, or decline
     * it with a reason, so it does not. The staff member is told either way.
     */
    public function update(ReviewLocationRequest $request, OfficeAttendance $officeAttendance): RedirectResponse
    {
        /** @var User $member */
        $member = $officeAttendance->user;

        if (! $officeAttendance->awaitsLocationReview()) {
            throw ValidationException::withMessages(['review' => 'This clock-in has already been reviewed or is not flagged.']);
        }

        if (Timesheet::isLockedFor($member, $officeAttendance->clocked_in_at)) {
            throw ValidationException::withMessages(['review' => 'This month\'s timesheet is already approved. Ask an administrator to reopen it first.']);
        }

        $approved = $request->approves();

        $officeAttendance->forceFill([
            'location_approved' => $approved,
            'location_reviewed_by' => $request->user()->id,
            'location_reviewed_at' => now(),
            'location_review_note' => $request->note(),
        ])->save();

        $officeAttendance->logChange(
            $request->user(),
            $approved ? 'location approved' : 'location declined',
            $request->note() ?? ($approved ? 'Location approved: counts towards attendance.' : 'Location declined: does not count towards attendance.'),
        );

        $member->notify(new LocationReviewActivity($approved ? LocationReviewActivity::Approved : LocationReviewActivity::Declined, $officeAttendance, $request->user()));

        Inertia::flash('toast', ['type' => 'success', 'message' => $approved
            ? __(':name\'s clock-in now counts towards their attendance.', ['name' => $member->name])
            : __(':name\'s clock-in was declined and does not count towards their attendance.', ['name' => $member->name])]);

        return back();
    }
}
