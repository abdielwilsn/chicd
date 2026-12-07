<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Timesheets\ReviewTimesheet;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateTimesheetSettingsRequest;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TimesheetSettingsController extends Controller
{
    /**
     * The timesheet deadline and reminders, with who reviews each staff
     * member's timesheets and who finalises them.
     */
    public function edit(Request $request, ReviewTimesheet $reviewTimesheet): Response
    {
        $staff = User::query()
            ->accessibleBy($request->user())
            ->whereNull('deactivated_at')
            ->with(['timesheetReviewer:id,name', 'lineManager:id,name', 'department:id,name'])
            ->orderBy('name')
            ->get();

        $schedule = SiteSetting::timesheetSchedule();
        $lastMonth = now(config('chicd.timezone'))->startOfMonth()->subMonthNoOverflow();

        return Inertia::render('admin/timesheet-settings/Edit', [
            'settings' => [
                'submission_day' => $schedule['submissionDay'],
                'reminder_days' => $schedule['reminderDays'],
            ],
            'example' => [
                'month' => $lastMonth->format('F Y'),
                'deadline' => SiteSetting::timesheetDeadline($lastMonth)->format('j F Y'),
            ],
            'reviewers' => $staff->map(fn (User $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'department' => $member->department?->name,
                'reviewer' => $member->timesheetReviewer->name ?? $member->lineManager?->name,
                'isAssigned' => $member->timesheet_reviewer_id !== null,
            ])->all(),
            'finalisers' => $reviewTimesheet->finalisers($staff)->pluck('name')->all(),
        ]);
    }

    /**
     * Save the deadline and reminders.
     */
    public function update(UpdateTimesheetSettingsRequest $request): RedirectResponse
    {
        SiteSetting::store($request->timesheetSettings());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Timesheet settings saved.')]);

        return back();
    }
}
