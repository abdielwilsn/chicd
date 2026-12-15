<?php

namespace App\Actions\Payroll;

use App\Actions\Timesheets\BuildMonthlyTimesheet;
use App\Actions\Timesheets\SummariseAttendance;
use App\Models\PayrollRecord;
use App\Models\SiteSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * A staff member's payslip for one month, from approved or paid pay: their
 * details, the salary, any attendance adjustment and its reason, each
 * deduction on its own line, the net pay and the month's attendance. Used
 * for the payslip page and its PDF.
 *
 * @phpstan-type Payslip array{month: string, monthLabel: string, reference: string, status: string, statusLabel: string, approvedOn: string|null, paidOn: string|null, organisation: array{name: string, address: string|null}, employee: array{name: string, email: string, staffNumber: string|null, jobTitle: string|null, department: string|null, employmentType: string|null, staffCategory: string|null}, salary: string, adjustment: array{label: string, amount: string, isDeduction: bool, note: string|null}|null, grossPay: string, deductions: list<array{name: string, basis: string|null, amount: string}>, totalDeductions: string, netPay: string, attendance: array{workingDays: int, daysWorked: int, lateDays: int, absentDays: int, leaveDays: int, holidays: int}}
 */
class BuildPayslip
{
    public function __construct(private BuildMonthlyTimesheet $buildTimesheet, private SummariseAttendance $summariseAttendance) {}

    /**
     * @return Payslip
     */
    public function handle(PayrollRecord $record): array
    {
        $user = $record->user;
        $timezone = config('chicd.timezone');
        $month = CarbonImmutable::createFromFormat('!Y-m', $record->month->format('Y-m'), $timezone);
        $timesheet = $this->buildTimesheet->handle($user, $month);
        $attendance = $this->summariseAttendance->handle($user, $month, $timesheet);
        $adjustment = $record->attendance_adjustment ?? 0;
        $pay = $record->approvedBreakdown() ?? CalculatePay::breakdown(0, $adjustment, []);

        return [
            'month' => $month->format('Y-m'),
            'monthLabel' => $month->format('F Y'),
            'reference' => sprintf('PS-%s-%05d', $month->format('Ym'), $user->id),
            'status' => $record->status->value,
            'statusLabel' => $record->status->label(),
            'approvedOn' => $record->approved_at?->setTimezone($timezone)->format('j F Y'),
            'paidOn' => $record->paid_at?->setTimezone($timezone)->format('j F Y'),
            'organisation' => [
                'name' => config('chicd.name'),
                'address' => SiteSetting::contact()['address'],
            ],
            'employee' => [
                'name' => $user->name,
                'email' => $user->email,
                'staffNumber' => $user->staff_number,
                'jobTitle' => $user->job_title,
                'department' => $user->department?->name,
                'employmentType' => $user->employment_type?->label(),
                'staffCategory' => $user->staff_category?->label(),
            ],
            'salary' => self::naira($record->monthly_salary ?? 0),
            'adjustment' => $adjustment === 0 ? null : [
                'label' => $adjustment < 0 ? 'Attendance deduction' : 'Attendance addition',
                'amount' => self::naira(abs($adjustment)),
                'isDeduction' => $adjustment < 0,
                'note' => $record->adjustment_note,
            ],
            'grossPay' => self::naira($pay['gross']),
            'deductions' => array_map(fn (array $line): array => [
                'name' => $line['name'],
                'basis' => CalculatePay::basis($line),
                'amount' => self::naira($line['amount']),
            ], $pay['deductions']),
            'totalDeductions' => self::naira($pay['totalDeductions']),
            'netPay' => self::naira($pay['net']),
            'attendance' => [
                'workingDays' => $attendance['workingDays'],
                'daysWorked' => $timesheet['totals']['daysWorked'],
                'lateDays' => count($attendance['lateDays']),
                'absentDays' => count($attendance['absentDays']),
                'leaveDays' => count($attendance['leaveDays']),
                'holidays' => count($attendance['holidays']),
            ],
        ];
    }

    /**
     * The payslip as a PDF download.
     */
    public function download(PayrollRecord $record): Response
    {
        $payslip = $this->handle($record);

        return Pdf::loadView('payroll.payslip-pdf', [
            'payslip' => $payslip,
            'generatedAt' => now(config('chicd.timezone'))->format('j F Y, H:i'),
        ])->setPaper('a4')->download(sprintf('chicd-payslip-%s-%s.pdf', Str::slug($payslip['employee']['name']), $payslip['month']));
    }

    /**
     * An amount in kobo formatted in naira, such as "₦150,000.00".
     */
    public static function naira(int $kobo): string
    {
        return Number::currency($kobo / 100, in: 'NGN', locale: 'en_NG') ?: '₦'.number_format($kobo / 100, 2);
    }
}
