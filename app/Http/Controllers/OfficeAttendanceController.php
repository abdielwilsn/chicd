<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClockInRequest;
use App\Http\Requests\ClockOutRequest;
use App\Models\Office;
use App\Models\OfficeAttendance;
use App\Models\User;
use App\Notifications\LocationReviewActivity;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class OfficeAttendanceController extends Controller
{
    /**
     * Clock in at the office.
     *
     * The time comes from the server, not the device. The location is checked
     * against the nearest approved location the staff member may work at. A
     * location outside it is recorded and flagged for review rather than
     * refused; the session counts towards attendance once it is approved.
     */
    public function store(ClockInRequest $request): RedirectResponse
    {
        $location = $request->locationAttributes('clock_in');
        $geofence = Office::checkGeofence($location['clock_in_latitude'], $location['clock_in_longitude'], user: $request->user());

        $request->user()->officeAttendances()->create([
            ...$location,
            'office_id' => $geofence['office_id'],
            'clocked_in_at' => now(),
            'clock_in_distance_metres' => $geofence['distance_metres'],
            'clocked_in_within_geofence' => $geofence['within_geofence'],
        ]);

        Inertia::flash('toast', $geofence['within_geofence']
            ? ['type' => 'success', 'message' => __('Clocked in.')]
            : ['type' => 'warning', 'message' => __('Clocked in. Your location was outside an approved location, so this clock-in has been flagged. It counts towards your attendance once your supervisor approves it.')]);

        return to_route('dashboard');
    }

    /**
     * Clock out of an open office session, checked against the same office
     * the session was clocked in at. If either end was outside it, the
     * staff member's supervisor (or else their timesheet reviewer) is asked
     * to review the session.
     */
    public function update(ClockOutRequest $request, OfficeAttendance $officeAttendance): RedirectResponse
    {
        $location = $request->locationAttributes('clock_out');
        $geofence = Office::checkGeofence(
            $location['clock_out_latitude'],
            $location['clock_out_longitude'],
            $officeAttendance->office,
        );

        $officeAttendance->update([
            ...$location,
            'clocked_out_at' => now(),
            'clock_out_distance_metres' => $geofence['distance_metres'],
            'clocked_out_within_geofence' => $geofence['within_geofence'],
        ]);

        if ($officeAttendance->isFlagged()) {
            $this->locationReviewer($request->user())?->notify(new LocationReviewActivity(LocationReviewActivity::Needed, $officeAttendance, $request->user()));
        }

        Inertia::flash('toast', match (true) {
            ! $geofence['within_geofence'] => ['type' => 'warning', 'message' => __('Clocked out. Your location was outside an approved location, so this session has been flagged. It counts towards your attendance once your supervisor approves it.')],
            $officeAttendance->isFlagged() => ['type' => 'warning', 'message' => __('Clocked out. This session was flagged at clock-in, so it counts towards your attendance once your supervisor approves it.')],
            default => ['type' => 'success', 'message' => __('Clocked out.')],
        });

        return to_route('dashboard');
    }

    /**
     * Who reviews the staff member's flagged sessions: their supervisor, or
     * else whoever reviews their timesheets, if still active.
     */
    private function locationReviewer(User $member): ?User
    {
        foreach ([$member->supervisor_id, $member->timesheetReviewerId()] as $id) {
            $reviewer = $id === null ? null : User::query()->whereNull('deactivated_at')->find($id);

            if ($reviewer !== null) {
                return $reviewer;
            }
        }

        return null;
    }
}
