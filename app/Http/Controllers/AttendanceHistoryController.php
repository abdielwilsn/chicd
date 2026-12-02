<?php

namespace App\Http\Controllers;

use App\Actions\Timesheets\BuildMonthlyTimesheet;
use App\Actions\Timesheets\ReviewTimesheet;
use App\Actions\Timesheets\SummariseAttendance;
use App\Concerns\ResolvesRequestedMonth;
use App\Http\Resources\CorrectionRequestResource;
use App\Http\Resources\FieldActivityResource;
use App\Http\Resources\OfficeAttendanceResource;
use App\Http\Resources\TimesheetStatusResource;
use App\Models\Timesheet;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceHistoryController extends Controller
{
    use ResolvesRequestedMonth;

    /**
     * Show the staff member's own office sessions and field activities for
     * one month, grouped by day, with the month's timesheet status and any
     * correction requests they have made.
     */
    public function index(Request $request, BuildMonthlyTimesheet $buildTimesheet, SummariseAttendance $summariseAttendance): Response
    {
        $month = $this->requestedMonth($request->string('month')->toString());
        $user = $request->user();
        $timesheet = $buildTimesheet->handle($user, $month);
        $review = $user->timesheets()->forMonth($month)->with(Timesheet::ReviewRelations)->first();

        return Inertia::render('attendance/Index', [
            ...$this->monthNavigation($month),
            'days' => collect($timesheet['days'])
                ->reverse()
                ->map(fn (array $day) => [
                    'date' => $day['date'],
                    'label' => $day['label'],
                    'officeAttendances' => OfficeAttendanceResource::collection($day['officeAttendances'])->resolve(),
                    'fieldActivities' => FieldActivityResource::collection($day['fieldActivities'])->resolve(),
                ])
                ->values()
                ->all(),
            'totals' => [
                'officeMinutes' => $timesheet['totals']['officeMinutes'],
                'fieldMinutes' => $timesheet['totals']['fieldMinutes'],
                'officeDays' => $timesheet['totals']['officeDays'],
                'fieldDays' => $timesheet['totals']['fieldDays'],
            ],
            'attendance' => $summariseAttendance->handle($user, $month, $timesheet),
            'lateAfter' => SummariseAttendance::lateAfterLabel($user),
            'timesheet' => [
                ...TimesheetStatusResource::forMonth($review),
                'reviewer' => $user->timesheetReviewerId() === null ? null : User::query()->whereKey($user->timesheetReviewerId())->value('name'),
            ],
            'today' => now(config('chicd.timezone'))->toDateString(),
            'correctionRequests' => CorrectionRequestResource::collection(
                $user->correctionRequests()->forMonth($month)->with('correctable')->latest()->latest('id')->get()
            )->resolve(),
        ]);
    }

    /**
     * Send a timesheet returned for correction back for review.
     */
    public function resubmit(Request $request, ReviewTimesheet $reviewTimesheet, string $month): RedirectResponse
    {
        $month = $this->monthFromPath($month);
        $reviewTimesheet->resubmit($request->user(), $month);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Your timesheet for :month was sent back for review.', ['month' => $month->format('F Y')])]);

        return back();
    }
}
