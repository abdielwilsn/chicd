<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $request['category'] }} decision — {{ $request['reference'] }}</title>
    <style>
        @page { margin: 36px 42px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #12241b; }
        h1 { font-size: 18px; margin: 0 0 2px; }
        h2 { font-size: 12px; margin: 18px 0 6px; text-transform: uppercase; letter-spacing: 0.5px; color: #1d5c3f; }
        .muted { color: #5b6b62; }
        .logo { display: block; height: 42px; margin-bottom: 6px; }
        .organisation { font-size: 12px; font-weight: bold; color: #1d5c3f; text-transform: uppercase; letter-spacing: 1px; }
        .header { border-bottom: 3px solid #f2b31b; padding-bottom: 10px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; width: 34%; padding: 5px 8px 5px 0; vertical-align: top; color: #5b6b62; font-weight: normal; }
        td { padding: 5px 0; vertical-align: top; }
        .rows tr { border-bottom: 1px solid #dfe6e1; }
        .status { display: inline-block; padding: 3px 8px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
        .approved { background: #dff1e5; color: #1d5c3f; }
        .declined { background: #f3e1df; color: #8a2b1f; }
        .history td { padding: 4px 8px 4px 0; border-bottom: 1px solid #dfe6e1; }
        .footer { margin-top: 28px; font-size: 9px; }
    </style>
</head>
<body>
    <div class="header">
        <img class="logo" src="{{ public_path('images/logo-mark.png') }}" alt="">
        <div class="organisation">{{ $organisation }}</div>
        <h1>Official record of decision</h1>
        <div class="muted">{{ $request['category'] }} request {{ $request['reference'] }}</div>
    </div>

    <p><span class="status {{ $isApproved ? 'approved' : 'declined' }}">{{ $statusLabel }}</span></p>

    <h2>Employee</h2>
    <table class="rows">
        <tr><th>Name</th><td>{{ $applicant->name }}</td></tr>
        <tr><th>Staff ID</th><td>{{ $applicant->staff_number ?? 'Not recorded' }}</td></tr>
        <tr><th>Job title</th><td>{{ $applicant->job_title ?? 'Not recorded' }}</td></tr>
        <tr><th>Department or unit</th><td>{{ $applicant->department?->name ?? 'Not recorded' }}</td></tr>
    </table>

    <h2>Request</h2>
    <table class="rows">
        <tr><th>Type</th><td>{{ $request['type'] }}</td></tr>
        <tr><th>Dates requested</th><td>{{ $request['firstDay'] }}@if ($request['lastDay'] !== $request['firstDay']) to {{ $request['lastDay'] }}@endif ({{ $request['days'] }} {{ $request['days'] === 1 ? 'day' : 'days' }})</td></tr>
        @if ($request['times'])
            <tr><th>Times</th><td>{{ $request['times'] }}</td></tr>
        @endif
        @if ($reason)
            <tr><th>Reason given</th><td>{{ $reason }}</td></tr>
        @endif
        <tr><th>Submitted</th><td>{{ $request['submitted'] }}</td></tr>
    </table>

    <h2>Decision</h2>
    <table class="rows">
        <tr><th>Status</th><td>{{ $statusLabel }}</td></tr>
        <tr><th>Approving officer</th><td>{{ $decider }}</td></tr>
        <tr><th>Date of decision</th><td>{{ $decidedAt }}</td></tr>
        @if ($decisionNote)
            <tr><th>Note</th><td>{{ $decisionNote }}</td></tr>
        @endif
    </table>

    @if (count($timeline) > 0)
        <h2>Approval history</h2>
        <table class="history">
            @foreach ($timeline as $entry)
                <tr>
                    <td style="width: 26%">{{ $entry['at'] }}</td>
                    <td>
                        {{ $entry['label'] }} by {{ $entry['author'] }}@if ($entry['forwardedTo']), sent to {{ $entry['forwardedTo'] }}@endif
                        @if ($entry['body'] && ! in_array($entry['action'], ['approved', 'declined'], true))
                            <br><span class="muted">{{ $entry['body'] }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>
    @endif

    <p class="footer muted">Generated from the CHICD staff portal on {{ $generatedAt }}.</p>
</body>
</html>
