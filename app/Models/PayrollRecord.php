<?php

namespace App\Models;

use App\Actions\Payroll\CalculatePay;
use App\Concerns\EncryptsAmounts;
use App\Enums\PayrollStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\PayrollRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One staff member's pay for one month. Admins manage it; once it is
 * approved the staff member can see it as a payslip.
 *
 * Amounts are in kobo and encrypted at rest. The monthly salary and the
 * deductions are copied from the staff member's setup when the pay is
 * approved, so a later change does not alter past months. Gross pay is the
 * salary plus the attendance adjustment, which an admin enters (negative for
 * a deduction); net pay is gross pay less the deductions.
 *
 * @phpstan-import-type DeductionLine from CalculatePay
 *
 * @property int $id
 * @property int $user_id
 * @property CarbonImmutable $month
 * @property int|null $monthly_salary
 * @property int|null $attendance_adjustment
 * @property string|null $adjustment_note
 * @property list<DeductionLine>|null $deductions Copied when the pay is approved
 * @property PayrollStatus $status
 * @property int|null $approved_by
 * @property CarbonImmutable|null $approved_at
 * @property int|null $paid_by
 * @property CarbonImmutable|null $paid_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['month', 'attendance_adjustment', 'adjustment_note'])]
class PayrollRecord extends Model
{
    /** @use HasFactory<PayrollRecordFactory> */
    use EncryptsAmounts, HasFactory;

    /**
     * A new record starts as Pending, before it is saved.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => PayrollStatus::Pending->value,
    ];

    /**
     * Gross pay: the salary plus the attendance adjustment, or null when no
     * salary is known.
     */
    public function approvedPay(?int $currentSalary = null): ?int
    {
        $salary = $this->monthly_salary ?? $currentSalary;

        return $salary === null ? null : $salary + ($this->attendance_adjustment ?? 0);
    }

    /**
     * The salary, adjustment, deductions and net pay copied at approval.
     * Null for pay that has not been approved.
     *
     * @return array{salary: int, adjustment: int, gross: int, deductions: list<DeductionLine>, totalDeductions: int, net: int}|null
     */
    public function approvedBreakdown(): ?array
    {
        if ($this->monthly_salary === null) {
            return null;
        }

        return CalculatePay::breakdown($this->monthly_salary, $this->attendance_adjustment ?? 0, $this->deductions ?? []);
    }

    /**
     * The record for one month (organisation time).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forMonth(Builder $query, CarbonInterface $month): void
    {
        $query->whereDate('month', $month->format('Y-m-01'));
    }

    /**
     * Pay that is approved or paid, which the staff member can see as a
     * payslip. Pending pay can still change, so it has no payslip yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onPayslip(Builder $query): void
    {
        $query->whereIn('status', [PayrollStatus::Approved, PayrollStatus::Paid]);
    }

    /**
     * The staff member being paid.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The admin who approved the pay.
     *
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * The admin who marked the pay as paid.
     *
     * @return BelongsTo<User, $this>
     */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    /**
     * The salary for the month, copied when the pay is approved.
     *
     * @return Attribute<int|null, int|null>
     */
    protected function monthlySalary(): Attribute
    {
        return self::encryptedAmount();
    }

    /**
     * The admin's adjustment for attendance: negative for a deduction.
     *
     * @return Attribute<int|null, int|null>
     */
    protected function attendanceAdjustment(): Attribute
    {
        return self::encryptedAmount();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'month' => 'date',
            'status' => PayrollStatus::class,
            'deductions' => 'encrypted:array',
            'approved_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }
}
