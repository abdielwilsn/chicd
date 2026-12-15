<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Payslip — {{ $payslip['monthLabel'] }}</title>
    <style>
        @page { margin: 36px 42px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #12241b; }
        h1 { font-size: 18px; margin: 0 0 2px; }
        h2 { font-size: 12px; margin: 18px 0 6px; text-transform: uppercase; letter-spacing: 0.5px; color: #1d5c3f; }
        .muted { color: #5b6b62; }
        .logo { display: block; height: 42px; margin-bottom: 6px; }
        .organisation { font-size: 12px; font-weight: bold; color: #1d5c3f; text-transform: uppercase; letter-spacing: 1px; }
        .address { white-space: pre-line; }
        .header { border-bottom: 3px solid #f2b31b; padding-bottom: 10px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; width: 34%; padding: 5px 8px 5px 0; vertical-align: top; color: #5b6b62; font-weight: normal; }
        td { padding: 5px 0; vertical-align: top; }
        .rows tr { border-bottom: 1px solid #dfe6e1; }
        .amount { text-align: right; white-space: nowrap; }
        .pay th { width: auto; }
        .subtotal td, .subtotal th { font-weight: bold; color: #12241b; }
        .net td, .net th { border-top: 2px solid #1d5c3f; font-weight: bold; font-size: 13px; color: #12241b; padding-top: 8px; }
        .status { display: inline-block; padding: 3px 8px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; background: #dff1e5; color: #1d5c3f; }
        .note { font-size: 10px; color: #5b6b62; }
        .footer { margin-top: 28px; font-size: 9px; }
    </style>
</head>
<body>
    <div class="header">
        <img class="logo" src="{{ public_path('images/logo-mark.png') }}" alt="">
        <div class="organisation">{{ $payslip['organisation']['name'] }}</div>
        @if ($payslip['organisation']['address'])
            <div class="muted address">{{ $payslip['organisation']['address'] }}</div>
        @endif
        <h1 style="margin-top: 10px;">Payslip — {{ $payslip['monthLabel'] }}</h1>
        <div class="muted">Reference {{ $payslip['reference'] }}</div>
    </div>

    <p>
        <span class="status">{{ $payslip['statusLabel'] }}</span>
        @if ($payslip['paidOn'])
            <span class="muted">Paid on {{ $payslip['paidOn'] }}</span>
        @elseif ($payslip['approvedOn'])
            <span class="muted">Approved on {{ $payslip['approvedOn'] }}, awaiting payment</span>
        @endif
    </p>

    <h2>Employee</h2>
    <table class="rows">
        <tr><th>Name</th><td>{{ $payslip['employee']['name'] }}</td></tr>
        <tr><th>Staff ID</th><td>{{ $payslip['employee']['staffNumber'] ?? 'Not recorded' }}</td></tr>
        <tr><th>Job title</th><td>{{ $payslip['employee']['jobTitle'] ?? 'Not recorded' }}</td></tr>
        <tr><th>Department or unit</th><td>{{ $payslip['employee']['department'] ?? 'Not recorded' }}</td></tr>
        <tr><th>Employment type</th><td>{{ $payslip['employee']['employmentType'] ?? 'Not recorded' }}</td></tr>
        <tr><th>Staff category</th><td>{{ $payslip['employee']['staffCategory'] ?? 'Not recorded' }}</td></tr>
        <tr><th>Pay period</th><td>{{ $payslip['monthLabel'] }}</td></tr>
    </table>

    <h2>Pay</h2>
    <table class="rows pay">
        <tr><th>Monthly salary</th><td class="amount">{{ $payslip['salary'] }}</td></tr>
        @if ($payslip['adjustment'])
            <tr>
                <th>
                    {{ $payslip['adjustment']['label'] }}
                    @if ($payslip['adjustment']['note'])
                        <div class="note">{{ $payslip['adjustment']['note'] }}</div>
                    @endif
                </th>
                <td class="amount">{{ $payslip['adjustment']['isDeduction'] ? '−' : '+' }} {{ $payslip['adjustment']['amount'] }}</td>
            </tr>
        @endif
        <tr class="subtotal"><th>Gross pay</th><td class="amount">{{ $payslip['grossPay'] }}</td></tr>
    </table>

    <h2>Deductions</h2>
    <table class="rows pay">
        @forelse ($payslip['deductions'] as $deduction)
            <tr>
                <th>
                    {{ $deduction['name'] }}
                    @if ($deduction['basis'])
                        <div class="note">{{ $deduction['basis'] }}</div>
                    @endif
                </th>
                <td class="amount">− {{ $deduction['amount'] }}</td>
            </tr>
        @empty
            <tr><th>No deductions apply</th><td class="amount">{{ $payslip['totalDeductions'] }}</td></tr>
        @endforelse
        @if ($payslip['deductions'] !== [])
            <tr class="subtotal"><th>Total deductions</th><td class="amount">− {{ $payslip['totalDeductions'] }}</td></tr>
        @endif
        <tr class="net"><th>Net pay</th><td class="amount">{{ $payslip['netPay'] }}</td></tr>
    </table>

    <h2>Attendance in {{ $payslip['monthLabel'] }}</h2>
    <table class="rows">
        <tr><th>Working days</th><td>{{ $payslip['attendance']['workingDays'] }}</td></tr>
        <tr><th>Days worked</th><td>{{ $payslip['attendance']['daysWorked'] }}</td></tr>
        <tr><th>Days on leave</th><td>{{ $payslip['attendance']['leaveDays'] }}</td></tr>
        <tr><th>Late days</th><td>{{ $payslip['attendance']['lateDays'] }}</td></tr>
        <tr><th>Absent days</th><td>{{ $payslip['attendance']['absentDays'] }}</td></tr>
        <tr><th>Public holidays</th><td>{{ $payslip['attendance']['holidays'] }}</td></tr>
    </table>

    <div class="footer muted">
        Generated from the {{ $payslip['organisation']['name'] }} staff portal on {{ $generatedAt }}. Amounts are in Nigerian naira.
    </div>
</body>
</html>
