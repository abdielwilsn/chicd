<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Timesheets\BuildMonthlyTimesheet;
use App\Actions\Timesheets\DownloadTimesheets;
use App\Actions\Timesheets\ReviewTimesheet;
use App\Actions\Timesheets\SummariseAttendance;
use App\Concerns\ResolvesRequestedMonth;
use App\Enums\Permission;
use App\Enums\TimesheetStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReopenTimesheetRequest;
use App\Http\Requests\Admin\ReturnTimesheetRequest;
use App\Http\Resources\AdminFieldActivityResource;
use App\Http\Resources\AdminOfficeAttendanceResource;
use App\Http\Resources\CorrectionRequestResource;
use App\Http\Resources\RecordChangeResource;
use App\Http\Resources\TimesheetStatusResource;
use App\Models\FieldActivity;
use App\Models\OfficeAttendance;
use App\Models\RecordChange;
use App\Models\SiteSetting;
use App\Models\Timesheet;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TimesheetController extends Controller
{
    use ResolvesRequestedMonth;

    public function __construct(private BuildMonthlyTimesheet $buildTimesheet, private SummariseAttendance $summariseAttendance, private ReviewTimesheet $reviewTimesheet) {}

    /**
     * Review one staff member's month: every record with the location captured,
     * their correction requests, and the audit trail.
     */
    public function show(Request $request, User $user, string $month): Response
    {
        $month = $this->monthFromPath($month);
        $timesheet = $this->buildTimesheet->handle($user, $month);
        $review = $user->timesheets()->forMonth($month)->with(Timesheet::ReviewRelations)->first();
        $correctionRequests = $user->correctionRequests()->forMonth($month)->with(['correctable', 'resolver', 'user'])->latest()->latest('id')->get();
        $viewer = $request->user();

        return Inertia::render('admin/timesheets/Show', [
            ...$this->monthNavigation($month),
            'staff' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
            'timesheet' => [
                ...TimesheetStatusResource::forMonth($review),
                'approvalBlockers' => $this->reviewTimesheet->approvalBlockers($user, $month, $timesheet['totals']['openRecords'], $correctionRequests->filter->isPending()->count(), $timesheet['totals']['awaitingLocationReview']),
                'deadline' => SiteSetting::timesheetDeadline($month)->format('j F Y'),
            ],
            'can' => [
                'review' => $viewer->canReviewTimesheetsOf($user),
                'finalise' => $viewer->hasPermission(Permission::FinaliseTimesheets),
            ],
            'totals' => $timesheet['totals'],
            'attendance' => $this->summariseAttendance->handle($user, $month, $timesheet),
            'lateAfter' => SummariseAttendance::lateAfterLabel($user),
            'days' => array_map(fn (array $day): array => [
                'date' => $day['date'],
                'label' => $day['label'],
                'officeAttendances' => AdminOfficeAttendanceResource::collection($day['officeAttendances'])->resolve(),
                'fieldActivities' => AdminFieldActivityResource::collection($day['fieldActivities'])->resolve(),
            ], $timesheet['days']),
            'correctionRequests' => CorrectionRequestResource::collection($correctionRequests)->resolve(),
            'history' => RecordChangeResource::collection($this->history($timesheet, $review))->resolve(),
            'programmes' => config('chicd.field_programmes'),
        ]);
    }

    /**
     * Return the month to the staff member for correction, with a note.
     */
    public function returnForCorrection(ReturnTimesheetRequest $request, User $user, string $month): RedirectResponse
    {
        $month = $this->monthFromPath($month);
        $this->reviewTimesheet->returnForCorrection($user, $month, $request->user(), $request->string('note')->squish()->toString());

        return $this->done(__(':name\'s timesheet for :month was returned for correction.', ['name' => $user->name, 'month' => $month->format('F Y')]));
    }

    /**
     * Approve the month, which locks its records.
     */
    public function approve(Request $request, User $user, string $month): RedirectResponse
    {
        $month = $this->monthFromPath($month);
        $this->reviewTimesheet->approve($user, $month, $request->user());

        return $this->done(__(':name\'s timesheet for :month is approved.', ['name' => $user->name, 'month' => $month->format('F Y')]));
    }

    /**
     * Submit the approved month for finalising.
     */
    public function submit(Request $request, User $user, string $month): RedirectResponse
    {
        $month = $this->monthFromPath($month);
        $this->reviewTimesheet->submitOne($user, $month, $request->user());

        return $this->done(__(':name\'s timesheet for :month was submitted for finalising.', ['name' => $user->name, 'month' => $month->format('F Y')]));
    }

    /**
     * Finalise the submitted month, so its pay can be approved.
     */
    public function finalise(Request $request, User $user, string $month): RedirectResponse
    {
        $month = $this->monthFromPath($month);
        $timesheet = $user->timesheets()->forMonth($month)->first();

        if ($timesheet?->status !== TimesheetStatus::Submitted) {
            throw ValidationException::withMessages(['approval' => 'Only a submitted timesheet can be finalised.']);
        }

        $this->reviewTimesheet->finalise(new EloquentCollection([$timesheet]), $request->user());

        return $this->done(__(':name\'s timesheet for :month is finalised.', ['name' => $user->name, 'month' => $month->format('F Y')]));
    }

    /**
     * Finalise every submitted timesheet for the month that the administrator
     * can see.
     */
    public function finaliseAll(Request $request, string $month): RedirectResponse
    {
        $month = $this->monthFromPath($month);
        $timesheets = Timesheet::query()
            ->forMonth($month)
            ->where('status', TimesheetStatus::Submitted)
            ->whereIn('user_id', User::query()->accessibleBy($request->user())->select('id'))
            ->get();

        $finalised = $this->reviewTimesheet->finalise($timesheets, $request->user());

        return $this->done(trans_choice('{0} No timesheets were waiting to be finalised.|{1} One timesheet for :month is finalised.|[2,*] :count timesheets for :month are finalised.', $finalised, ['month' => $month->format('F Y')]));
    }

    /**
     * Reopen a locked month so its records can be corrected again. A finalised
     * month can only be reopened by an administrator who finalises.
     */
    public function reopen(ReopenTimesheetRequest $request, User $user, string $month): RedirectResponse
    {
        $month = $this->monthFromPath($month);
        $review = $user->timesheets()->forMonth($month)->first();

        abort_unless($review?->isLocked(), 404);
        abort_if($review->isFinalised() && ! $request->user()->hasPermission(Permission::FinaliseTimesheets), 403, 'Only an administrator who finalises timesheets can reopen a finalised one.');

        $this->reviewTimesheet->reopen($user, $month, $request->user(), $request->string('reason')->toString());

        return $this->done(__('Timesheet reopened for corrections.'));
    }

    /**
     * Download one staff member's timesheet, approved or not.
     */
    public function download(DownloadTimesheets $download, User $user, string $month, string $format): HttpResponse|StreamedResponse
    {
        $month = $this->monthFromPath($month);

        return $download->handle($format, $month, [[
            'user' => $user,
            'review' => $user->timesheets()->forMonth($month)->with(Timesheet::ReviewRelations)->first(),
            'timesheet' => $this->buildTimesheet->handle($user, $month),
        ]], sprintf('chicd-timesheet-%s-%s', Str::slug($user->name), $month->format('Y-m')));
    }

    /**
     * Download the timesheet of every staff member within the admin's reach
     * for a month in one file.
     */
    public function consolidated(Request $request, DownloadTimesheets $download, string $month, string $format): HttpResponse|StreamedResponse
    {
        $month = $this->monthFromPath($month);
        $reviews = Timesheet::query()->forMonth($month)->with(Timesheet::ReviewRelations)->get()->keyBy('user_id');

        $sheets = [];
        foreach (User::query()->accessibleBy($request->user())->employedDuring($month)->orderBy('name')->get() as $user) {
            $sheets[] = [
                'user' => $user,
                'review' => $reviews->get($user->id),
                'timesheet' => $this->buildTimesheet->handle($user, $month),
            ];
        }

        return $download->handle($format, $month, $sheets, 'chicd-consolidated-timesheet-'.$month->format('Y-m'));
    }

    /**
     * Go back with a success message.
     */
    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    /**
     * Audit trail entries for the month's records and the timesheet itself.
     *
     * @param  array{days: list<array{officeAttendances: Collection<int, OfficeAttendance>, fieldActivities: Collection<int, FieldActivity>}>}  $timesheet
     * @return EloquentCollection<int, RecordChange>
     */
    private function history(array $timesheet, ?Timesheet $review): EloquentCollection
    {
        $officeIds = collect($timesheet['days'])->flatMap(fn (array $day) => $day['officeAttendances']->pluck('id'))->all();
        $fieldIds = collect($timesheet['days'])->flatMap(fn (array $day) => $day['fieldActivities']->pluck('id'))->all();

        return RecordChange::query()
            ->where(function (Builder $query) use ($officeIds, $fieldIds, $review): void {
                $query->where(fn (Builder $query) => $query->where('auditable_type', 'office_attendance')->whereIn('auditable_id', $officeIds))
                    ->orWhere(fn (Builder $query) => $query->where('auditable_type', 'field_activity')->whereIn('auditable_id', $fieldIds))
                    ->when($review, fn (Builder $query) => $query->orWhere(fn (Builder $query) => $query->where('auditable_type', 'timesheet')->where('auditable_id', $review->id)));
            })
            ->with(['auditable', 'changedBy'])
            ->latest('created_at')
            ->latest('id')
            ->get();
    }
}
