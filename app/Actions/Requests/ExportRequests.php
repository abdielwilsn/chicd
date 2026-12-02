<?php

namespace App\Actions\Requests;

use App\Models\LeaveRequest;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Downloads requests: a history of leave, absence and permission requests as
 * a PDF or a CSV file (which Excel opens), and the official record of one
 * decision as a PDF.
 *
 * Histories hold the request and its outcome only, never comments. The
 * decision record holds the steps and notes the downloader may see, through
 * BuildRequestTimeline.
 */
class ExportRequests
{
    public function __construct(private BuildRequestTimeline $buildTimeline) {}

    /**
     * Download a history of requests.
     *
     * @param  Collection<int, LeaveRequest>  $leaveRequests  With user.department and decider loaded
     */
    public function history(string $format, Collection $leaveRequests, string $title, string $filename): Response|StreamedResponse
    {
        $rows = $leaveRequests->map(fn (LeaveRequest $leaveRequest): array => $this->row($leaveRequest))->all();

        if ($format === 'pdf') {
            return Pdf::loadView('requests.history-pdf', [
                'organisation' => config('chicd.name'),
                'title' => $title,
                'generatedAt' => now(config('chicd.timezone'))->format('j F Y, H:i'),
                'rows' => $rows,
            ])->setPaper('a4', 'landscape')->download($filename.'.pdf');
        }

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                throw new RuntimeException('Could not open the output stream for the request history CSV.');
            }

            // A byte-order mark so Excel opens the file as UTF-8.
            fwrite($output, "\u{FEFF}");
            fputcsv($output, ['Reference', 'Staff ID', 'Staff member', 'Department', 'Request', 'Type', 'First day', 'Last day', 'Times', 'Days', 'Status', 'Submitted', 'Decided by', 'Decided on', 'Decision note'], escape: '');

            foreach ($rows as $row) {
                fputcsv($output, array_map(fn (mixed $value): string => $this->safeCell((string) $value), array_values($row)), escape: '');
            }

            fclose($output);
        }, $filename.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Download the official record of a decided request, as the downloader
     * may see it.
     */
    public function decisionRecord(LeaveRequest $leaveRequest, User $viewer): Response
    {
        $leaveRequest->loadMissing(['user.department', 'decider']);
        $timezone = config('chicd.timezone');
        $decider = $leaveRequest->decider;

        return Pdf::loadView('requests.decision-pdf', [
            'organisation' => config('chicd.name'),
            'generatedAt' => now($timezone)->format('j F Y, H:i'),
            'request' => $this->row($leaveRequest),
            'applicant' => $leaveRequest->user,
            'reason' => $leaveRequest->reason,
            'isApproved' => $leaveRequest->status->value === 'approved',
            'statusLabel' => $leaveRequest->status->label(),
            'decider' => $decider ? trim($decider->name.($decider->job_title ? ', '.$decider->job_title : '')) : 'Not recorded',
            'decidedAt' => $leaveRequest->decided_at?->setTimezone($timezone)->format('j F Y, H:i') ?? '',
            'decisionNote' => $leaveRequest->decision_note,
            'timeline' => array_values(array_filter(
                $this->buildTimeline->handle($leaveRequest, $viewer),
                fn (array $entry): bool => in_array($entry['action'], ['submitted', 'reviewed', 'recommended_approval', 'recommended_rejection', 'approved', 'declined'], true),
            )),
        ])->download(sprintf('chicd-%s-decision-%s.pdf', strtolower($leaveRequest->category->value), $leaveRequest->reference()));
    }

    /**
     * One request as a row of the history.
     *
     * @return array{reference: string, staffNumber: string, staff: string, department: string, category: string, type: string, firstDay: string, lastDay: string, times: string, days: int, status: string, submitted: string, decidedBy: string, decidedOn: string, decisionNote: string}
     */
    private function row(LeaveRequest $leaveRequest): array
    {
        $timezone = config('chicd.timezone');

        return [
            'reference' => $leaveRequest->reference(),
            'staffNumber' => $leaveRequest->user->staff_number ?? '',
            'staff' => $leaveRequest->user->name,
            'department' => $leaveRequest->user->department?->name ?? '',
            'category' => $leaveRequest->category->label(),
            'type' => $leaveRequest->typeLabel(),
            'firstDay' => $leaveRequest->starts_on->format('j M Y'),
            'lastDay' => $leaveRequest->ends_on->format('j M Y'),
            'times' => $leaveRequest->starts_at_time ? $leaveRequest->starts_at_time.'–'.$leaveRequest->ends_at_time : '',
            'days' => (int) $leaveRequest->starts_on->diffInDays($leaveRequest->ends_on) + 1,
            'status' => $leaveRequest->status->label(),
            'submitted' => $leaveRequest->created_at?->setTimezone($timezone)->format('j M Y, H:i') ?? '',
            'decidedBy' => $leaveRequest->decider->name ?? '',
            'decidedOn' => $leaveRequest->decided_at?->setTimezone($timezone)->format('j M Y, H:i') ?? '',
            'decisionNote' => $leaveRequest->decision_note ?? '',
        ];
    }

    /**
     * Stop a spreadsheet treating a cell that starts with =, +, - or @ as a
     * formula.
     */
    private function safeCell(string $value): string
    {
        return $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true) ? "'".$value : $value;
    }
}
