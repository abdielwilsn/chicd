<?php

namespace App\Http\Controllers;

use App\Actions\Timesheets\BuildMonthlyTimesheet;
use App\Actions\Timesheets\DownloadTimesheets;
use App\Actions\Timesheets\ReviewTimesheet;
use App\Actions\Timesheets\SummariseAttendance;
use App\Concerns\ResolvesRequestedMonth;
use App\Enums\TimesheetStatus;
use App\Http\Requests\Admin\ReturnTimesheetRequest;
use App\Http\Resources\CorrectionRequestResource;
use App\Http\Resources\FieldActivityResource;
use App\Http\Resources\OfficeAttendanceResource;
use App\Http\Resources\RecordChangeResource;
use App\Http\Resources\TimesheetStatusResource;
use App\Models\SiteSetting;
use App\Models\Timesheet;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The reviewing officer's timesheets: the staff whose monthly timesheets they
 * review, return for correction, approve and submit for finalising.
 */
class TimesheetReviewController extends Controller
{
    use ResolvesRequestedMonth;

    public function __construct(private BuildMonthlyTimesheet $buildTimesheet, private ReviewTimesheet $reviewTimesheet) {}

    /**
     * The officer's staff for one month, with where each timesheet is. Without
     * a month it opens on last month, the one usually under review.
     */
    public function index(Request $request): Response
    {
        $month = $request->filled('month')
            ? $this->requestedMonth($request->string('month')->toString())
            : now(config('chicd.timezone'))->startOfMonth()->subMonthNoOverflow();
        $officer = $request->user();
        $reviews = Timesheet::query()->forMonth($month)->get()->keyBy('user_id');

        $staff = $this->reviewedStaff($officer, $month)->map(function (User $member) use ($month, $reviews): array {
            $timesheet = $this->buildTimesheet->handle($member, $month);
            $status = $reviews->get($member->id)->status ?? TimesheetStatus::Pending;

            return [
                'id' => $member->id,
                'name' => $member->name,
                'jobTitle' => $member->job_title,
                'status' => $status->value,
                'statusLabel' => $status->label(),
                'officeMinutes' => $timesheet['totals']['officeMinutes'],
                'fieldMinutes' => $timesheet['totals']['fieldMinutes'],
                'openRecords' => $timesheet['totals']['openRecords'],
                'pendingCorrections' => $member->correctionRequests()->pending()->forMonth($month)->count(),
            ];
        });

        return Inertia::render('timesheet-reviews/Index', [
            ...$this->monthNavigation($month),
            'deadline' => SiteSetting::timesheetDeadline($month)->format('j F Y'),
            'staff' => $staff->values()->all(),
            'approvedCount' => $staff->where('status', TimesheetStatus::Approved->value)->count(),
        ]);
    }

    /**
     * One staff member's month for review.
     */
    public function show(Request $request, SummariseAttendance $summariseAttendance, User $user, string $month): Response
    {
        $month = $this->monthFromPath($month);
        $timesheet = $this->buildTimesheet->handle($user, $month);
        $review = $user->timesheets()->forMonth($month)->with(Timesheet::ReviewRelations)->first();
        $correctionRequests = $user->correctionRequests()->forMonth($month)->with(['correctable', 'resolver'])->latest()->latest('id')->get();

        return Inertia::render('timesheet-reviews/Show', [
            ...$this->monthNavigation($month),
            'staff' => ['id' => $user->id, 'name' => $user->name, 'jobTitle' => $user->job_title],
            'timesheet' => [
                ...TimesheetStatusResource::forMonth($review),
                'approvalBlockers' => $this->reviewTimesheet->approvalBlockers($user, $month, $timesheet['totals']['openRecords'], $correctionRequests->filter->isPending()->count(), $timesheet['totals']['awaitingLocationReview']),
                'deadline' => SiteSetting::timesheetDeadline($month)->format('j F Y'),
            ],
            'totals' => $timesheet['totals'],
            'attendance' => $summariseAttendance->handle($user, $month, $timesheet),
            'lateAfter' => SummariseAttendance::lateAfterLabel($user),
            'days' => collect($timesheet['days'])
                ->map(fn (array $day): array => [
                    'date' => $day['date'],
                    'label' => $day['label'],
                    'officeAttendances' => OfficeAttendanceResource::collection($day['officeAttendances'])->resolve(),
                    'fieldActivities' => FieldActivityResource::collection($day['fieldActivities'])->resolve(),
                ])
                ->all(),
            'correctionRequests' => CorrectionRequestResource::collection($correctionRequests)->resolve(),
            'history' => $review === null ? [] : RecordChangeResource::collection(
                $review->recordChanges()->with(['auditable', 'changedBy'])->latest('created_at')->latest('id')->get()
            )->resolve(),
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
     * Submit one approved month for finalising.
     */
    public function submit(Request $request, User $user, string $month): RedirectResponse
    {
        $month = $this->monthFromPath($month);
        $this->reviewTimesheet->submitOne($user, $month, $request->user());

        return $this->done(__(':name\'s timesheet for :month was submitted for finalising.', ['name' => $user->name, 'month' => $month->format('F Y')]));
    }

    /**
     * Submit every approved timesheet of the officer's staff for the month.
     */
    public function submitAll(Request $request, string $month): RedirectResponse
    {
        $month = $this->monthFromPath($month);
        $officer = $request->user();
        $timesheets = Timesheet::query()
            ->forMonth($month)
            ->where('status', TimesheetStatus::Approved)
            ->whereIn('user_id', $this->reviewedStaff($officer, $month)->modelKeys())
            ->get();

        $submitted = $this->reviewTimesheet->submit($timesheets, $month, $officer);

        return $this->done(trans_choice('{0} No approved timesheets were waiting to be submitted.|{1} One timesheet for :month was submitted for finalising.|[2,*] :count timesheets for :month were submitted for finalising.', $submitted, ['month' => $month->format('F Y')]));
    }

    /**
     * Download the staff member's timesheet for the month.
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
     * Staff employed during the month whose timesheets the officer reviews.
     *
     * @return EloquentCollection<int, User>
     */
    private function reviewedStaff(User $officer, CarbonImmutable $month): EloquentCollection
    {
        return User::query()
            ->timesheetsReviewedBy($officer)
            ->whereKeyNot($officer->id)
            ->employedDuring($month)
            ->orderBy('name')
            ->get();
    }

    /**
     * Go back with a success message.
     */
    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
