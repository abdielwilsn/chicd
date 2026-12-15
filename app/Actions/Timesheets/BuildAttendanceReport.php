<?php

namespace App\Actions\Timesheets;

use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * One staff member's attendance over any run of days: their office sessions
 * and field activities, the totals, and their working, late, absent, leave
 * and holiday days. Monthly timesheets stay the routine record; this report
 * is for looking at a custom period, on screen or as a download.
 *
 * @phpstan-import-type MonthlyTimesheet from BuildMonthlyTimesheet
 * @phpstan-import-type AttendanceSummary from SummariseAttendance
 *
 * @phpstan-type AttendanceReport array{user: User, from: CarbonImmutable, to: CarbonImmutable, periodLabel: string, timesheet: MonthlyTimesheet, summary: AttendanceSummary}
 */
class BuildAttendanceReport
{
    /**
     * The longest period one report covers, in days.
     */
    public const int MaxDays = 366;

    public function __construct(
        private BuildMonthlyTimesheet $buildTimesheet,
        private SummariseAttendance $summariseAttendance,
        private DownloadTimesheets $downloadTimesheets,
    ) {}

    /**
     * @param  CarbonImmutable  $from  The first day, in organisation time
     * @param  CarbonImmutable  $to  The last day (included), in organisation time
     * @return AttendanceReport
     */
    public function handle(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $from = $from->startOfDay();
        $to = $to->startOfDay();
        $timesheet = $this->buildTimesheet->forPeriod($user, $from, $to->addDay());

        return [
            'user' => $user,
            'from' => $from,
            'to' => $to,
            'periodLabel' => self::periodLabel($from, $to),
            'timesheet' => $timesheet,
            'summary' => $this->summariseAttendance->handlePeriod($user, $from, $to, $timesheet),
        ];
    }

    /**
     * The period in words, such as "3 March 2026 to 14 April 2026".
     */
    public static function periodLabel(CarbonImmutable $from, CarbonImmutable $to): string
    {
        return $from->isSameDay($to) ? $from->format('j F Y') : $from->format('j F Y').' to '.$to->format('j F Y');
    }

    /**
     * The report as a PDF or CSV download.
     *
     * @param  AttendanceReport  $report
     */
    public function download(array $report, string $format): Response|StreamedResponse
    {
        $filename = sprintf('chicd-attendance-%s-%s-to-%s', Str::slug($report['user']->name), $report['from']->toDateString(), $report['to']->toDateString());

        return $format === 'pdf' ? $this->pdf($report, $filename) : $this->csv($report, $filename);
    }

    /**
     * @param  AttendanceReport  $report
     */
    private function pdf(array $report, string $filename): Response
    {
        return Pdf::loadView('timesheets.report-pdf', [
            'organisation' => config('chicd.name'),
            'name' => $report['user']->name,
            'email' => $report['user']->email,
            'periodLabel' => $report['periodLabel'],
            'totals' => $report['timesheet']['totals'],
            'summary' => $report['summary'],
            'lines' => $this->downloadTimesheets->lines($report['timesheet']),
            'generatedAt' => now(config('chicd.timezone'))->format('j F Y, H:i'),
        ])->setPaper('a4', 'landscape')->download($filename.'.pdf');
    }

    /**
     * A summary block, then one row per record.
     *
     * @param  AttendanceReport  $report
     */
    private function csv(array $report, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($report): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                throw new RuntimeException('Could not open the output stream for the attendance report CSV.');
            }

            $totals = $report['timesheet']['totals'];
            $summary = $report['summary'];

            // A byte-order mark so Excel opens the file as UTF-8.
            fwrite($output, "\u{FEFF}");

            foreach ([
                ['Attendance report', $report['user']->name],
                ['Email', $report['user']->email],
                ['Period', $report['periodLabel']],
                ['Working days', $summary['workingDays']],
                ['Days worked', $totals['daysWorked']],
                ['Late days', count($summary['lateDays'])],
                ['Absent days', count($summary['absentDays'])],
                ['Leave days', count($summary['leaveDays'])],
                ['Public holidays', count($summary['holidays'])],
                ['Office hours', number_format($totals['officeMinutes'] / 60, 2, '.', '')],
                ['Field hours', number_format($totals['fieldMinutes'] / 60, 2, '.', '')],
                ['Clock-ins outside an approved location', $totals['flaggedClockings']],
                [],
            ] as $row) {
                fputcsv($output, $row, escape: '');
            }

            fputcsv($output, ['Date', 'Type', 'Office or programme', 'Activity', 'Location', 'Start', 'End', 'Minutes', 'Hours', 'Flag'], escape: '');

            foreach ($this->downloadTimesheets->lines($report['timesheet']) as $line) {
                fputcsv($output, [
                    $line['date'],
                    $line['type'],
                    $line['where'],
                    $line['activity'],
                    $line['location'],
                    $line['start'],
                    $line['end'],
                    $line['minutes'],
                    $line['minutes'] === null ? null : number_format($line['minutes'] / 60, 2, '.', ''),
                    $line['flag'],
                ], escape: '');
            }

            fclose($output);
        }, $filename.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
