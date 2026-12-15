<?php

namespace App\Http\Controllers;

use App\Actions\Payroll\BuildPayslip;
use App\Concerns\ResolvesRequestedMonth;
use App\Models\PayrollRecord;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The signed-in staff member's own payslips. A month has a payslip once its
 * pay is approved.
 */
class PayslipController extends Controller
{
    use ResolvesRequestedMonth;

    public function __construct(private BuildPayslip $buildPayslip) {}

    /**
     * Every month with a payslip, newest first.
     */
    public function index(Request $request): Response
    {
        $timezone = config('chicd.timezone');

        return Inertia::render('payslips/Index', [
            'payslips' => $request->user()->payrollRecords()->onPayslip()->latest('month')->get()
                ->map(fn (PayrollRecord $record): array => [
                    'month' => $record->month->format('Y-m'),
                    'monthLabel' => $record->month->format('F Y'),
                    'status' => $record->status->value,
                    'statusLabel' => $record->status->label(),
                    'netPay' => BuildPayslip::naira($record->approvedBreakdown()['net'] ?? 0),
                    'paidOn' => $record->paid_at?->setTimezone($timezone)->format('j F Y'),
                ])
                ->all(),
        ]);
    }

    /**
     * One month's payslip.
     */
    public function show(Request $request, string $month): Response
    {
        return Inertia::render('payslips/Show', [
            'payslip' => $this->buildPayslip->handle($this->payslipRecord($request, $month)),
        ]);
    }

    /**
     * One month's payslip as a PDF.
     */
    public function download(Request $request, string $month): HttpResponse
    {
        return $this->buildPayslip->download($this->payslipRecord($request, $month));
    }

    /**
     * The signed-in staff member's approved or paid pay for the month. Any
     * other month, or anyone else's pay, is not found.
     */
    private function payslipRecord(Request $request, string $month): PayrollRecord
    {
        $record = $request->user()->payrollRecords()->onPayslip()->forMonth($this->monthFromPath($month))->firstOrFail();
        $record->setRelation('user', $request->user()->load('department'));

        return $record;
    }
}
