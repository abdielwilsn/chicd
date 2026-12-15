@php
    $hours = fn (int $minutes): string => sprintf('%dh %02dm', intdiv($minutes, 60), $minutes % 60);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Attendance report — {{ $name }} — {{ $periodLabel }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #12241b; }
        h1 { font-size: 18px; margin: 0 0 2px; }
        h2 { font-size: 14px; margin: 0 0 2px; }
        h3 { font-size: 11px; margin: 14px 0 2px; text-transform: uppercase; letter-spacing: 0.5px; }
        .muted { color: #5b6b62; }
        .logo { display: block; height: 42px; margin-bottom: 6px; }
        .organisation { font-size: 11px; font-weight: bold; color: #1d5c3f; text-transform: uppercase; letter-spacing: 1px; }
        .header { border-bottom: 3px solid #f2b31b; padding-bottom: 8px; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { text-align: left; background: #e9f1ec; padding: 5px 6px; font-size: 9px; text-transform: uppercase; letter-spacing: 0.5px; }
        td { padding: 4px 6px; border-bottom: 1px solid #dfe6e1; vertical-align: top; }
        .number { text-align: right; white-space: nowrap; }
        .flag { color: #9a5b00; }
        .summary td { border: 1px solid #dfe6e1; text-align: center; width: 12.5%; }
        .summary strong { display: block; font-size: 15px; }
    </style>
</head>
<body>
    <div class="header">
        <img class="logo" src="{{ public_path('images/logo-mark.png') }}" alt="">
        <div class="organisation">{{ $organisation }}</div>
        <h1>Attendance report — {{ $periodLabel }}</h1>
        <h2>{{ $name }} <span class="muted">· {{ $email }}</span></h2>
    </div>

    <table class="summary">
        <tr>
            <td><strong>{{ $summary['workingDays'] }}</strong>Working days</td>
            <td><strong>{{ $totals['daysWorked'] }}</strong>Days worked</td>
            <td><strong>{{ count($summary['lateDays']) }}</strong>Late</td>
            <td><strong>{{ count($summary['absentDays']) }}</strong>Absent</td>
            <td><strong>{{ count($summary['leaveDays']) }}</strong>On leave</td>
            <td><strong>{{ count($summary['holidays']) }}</strong>Public holidays</td>
            <td><strong>{{ $hours($totals['officeMinutes']) }}</strong>Office time</td>
            <td><strong>{{ $hours($totals['fieldMinutes']) }}</strong>Field time</td>
        </tr>
    </table>

    <h3>Records</h3>
    @if ($lines === [])
        <p class="muted">Nothing was recorded in this period.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Office or programme</th>
                    <th>Activity</th>
                    <th>Location</th>
                    <th>Start</th>
                    <th>End</th>
                    <th class="number">Time</th>
                    <th>Flag</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lines as $line)
                    <tr>
                        <td>{{ \Carbon\CarbonImmutable::parse($line['date'])->format('D j M Y') }}</td>
                        <td>{{ $line['type'] }}</td>
                        <td>{{ $line['where'] }}</td>
                        <td>{{ $line['activity'] }}</td>
                        <td>{{ $line['location'] }}</td>
                        <td>{{ $line['start'] }}</td>
                        <td>{{ $line['end'] }}</td>
                        <td class="number">{{ $line['minutes'] === null ? '—' : $hours($line['minutes']) }}</td>
                        <td class="flag">{{ $line['flag'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($summary['lateDays'] !== [])
        <h3>Late</h3>
        <p>
            @foreach ($summary['lateDays'] as $day)
                {{ $day['label'] }} (started {{ $day['startedAt'] }}, due {{ $day['scheduledStart'] }})@if (! $loop->last); @endif
            @endforeach
        </p>
    @endif

    @if ($summary['absentDays'] !== [])
        <h3>Absent</h3>
        <p>{{ collect($summary['absentDays'])->pluck('label')->implode('; ') }}</p>
    @endif

    @if ($summary['leaveDays'] !== [])
        <h3>On leave</h3>
        <p>
            @foreach ($summary['leaveDays'] as $day)
                {{ $day['label'] }} ({{ $day['type'] }})@if (! $loop->last); @endif
            @endforeach
        </p>
    @endif

    <p class="muted">Open records, and sessions outside an approved location that are not approved, are listed but not counted. Generated {{ $generatedAt }}.</p>
</body>
</html>
