<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #12241b; }
        h1 { font-size: 16px; margin: 0 0 2px; }
        .muted { color: #5b6b62; }
        .logo { display: block; height: 42px; margin-bottom: 6px; }
        .organisation { font-size: 11px; font-weight: bold; color: #1d5c3f; text-transform: uppercase; letter-spacing: 1px; }
        .header { border-bottom: 3px solid #f2b31b; padding-bottom: 8px; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; background: #e9f1ec; padding: 5px 5px; font-size: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        td { padding: 4px 5px; border-bottom: 1px solid #dfe6e1; vertical-align: top; }
        .number { text-align: right; white-space: nowrap; }
    </style>
</head>
<body>
    <div class="header">
        <img class="logo" src="{{ public_path('images/logo-mark.png') }}" alt="">
        <div class="organisation">{{ $organisation }}</div>
        <h1>{{ $title }}</h1>
        <div class="muted">Generated {{ $generatedAt }}. {{ count($rows) }} {{ count($rows) === 1 ? 'request' : 'requests' }}.</div>
    </div>

    @if (count($rows) === 0)
        <p>No requests match.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Staff member</th>
                    <th>Department</th>
                    <th>Request</th>
                    <th>Dates</th>
                    <th class="number">Days</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th>Decided by</th>
                    <th>Decision note</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row['reference'] }}</td>
                        <td>{{ $row['staff'] }}@if ($row['staffNumber'])<br><span class="muted">{{ $row['staffNumber'] }}</span>@endif</td>
                        <td>{{ $row['department'] }}</td>
                        <td>{{ $row['category'] }}<br><span class="muted">{{ $row['type'] }}</span></td>
                        <td>{{ $row['firstDay'] }}@if ($row['lastDay'] !== $row['firstDay']) – {{ $row['lastDay'] }}@endif @if ($row['times'])<br><span class="muted">{{ $row['times'] }}</span>@endif</td>
                        <td class="number">{{ $row['days'] }}</td>
                        <td>{{ $row['status'] }}</td>
                        <td>{{ $row['submitted'] }}</td>
                        <td>{{ $row['decidedBy'] }}@if ($row['decidedOn'])<br><span class="muted">{{ $row['decidedOn'] }}</span>@endif</td>
                        <td>{{ $row['decisionNote'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
