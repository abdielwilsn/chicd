<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Timesheets\BuildAttendanceReport;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AttendanceReportRequest;
use App\Http\Resources\AdminFieldActivityResource;
use App\Http\Resources\AdminOfficeAttendanceResource;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A custom attendance report: any staff member within the administrator's
 * reach, over any period up to a year, on screen or as a download. Monthly
 * timesheets and consolidated reports stay on the Staff attendance page.
 */
class AttendanceReportController extends Controller
{
    /**
     * The staff to choose from and, once one is chosen, their records and
     * summary for the period.
     */
    public function index(AttendanceReportRequest $request, BuildAttendanceReport $buildReport): Response
    {
        $administrator = $request->user();
        [$from, $to] = $request->period();

        $member = $request->filled('staff')
            ? User::query()->accessibleBy($administrator)->find($request->integer('staff'))
            : null;

        $report = $member ? $buildReport->handle($member, $from, $to) : null;

        return Inertia::render('admin/attendance-reports/Index', [
            'staff' => User::query()->accessibleBy($administrator)->orderByRaw('deactivated_at is not null')->orderBy('name')->get(['id', 'name', 'staff_number', 'deactivated_at'])
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'detail' => collect([$user->staff_number, $user->isActive() ? null : 'left CHICD'])->filter()->implode(' · '),
                ]),
            'filters' => [
                'staff' => $member?->id,
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
            'today' => now(config('chicd.timezone'))->toDateString(),
            'canDownload' => $administrator->hasPermission(Permission::DownloadReports),
            'report' => $report === null ? null : [
                'staff' => ['id' => $report['user']->id, 'name' => $report['user']->name, 'email' => $report['user']->email],
                'periodLabel' => $report['periodLabel'],
                'totals' => $report['timesheet']['totals'],
                'attendance' => $report['summary'],
                'days' => array_map(fn (array $day): array => [
                    'date' => $day['date'],
                    'label' => CarbonImmutable::parse($day['date'], config('chicd.timezone'))->format('l j F Y'),
                    'officeAttendances' => AdminOfficeAttendanceResource::collection($day['officeAttendances'])->resolve(),
                    'fieldActivities' => AdminFieldActivityResource::collection($day['fieldActivities'])->resolve(),
                ], $report['timesheet']['days']),
            ],
        ]);
    }

    /**
     * Download the report for the period as a PDF or CSV file.
     */
    public function download(AttendanceReportRequest $request, BuildAttendanceReport $buildReport, User $user, string $format): HttpResponse|StreamedResponse
    {
        [$from, $to] = $request->period();

        return $buildReport->download($buildReport->handle($user, $from, $to), $format);
    }
}
