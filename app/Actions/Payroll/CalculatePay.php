<?php

namespace App\Actions\Payroll;

use App\Enums\DeductionMethod;
use App\Models\DeductionType;
use App\Models\StaffDeduction;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Works out a staff member's deductions and net pay from their monthly
 * salary, the month's attendance adjustment and their deduction setup.
 *
 * Gross pay is the salary plus the adjustment (negative for a deduction for
 * attendance). Percentage deductions are worked out on the monthly salary.
 * Net pay is gross pay less every deduction.
 *
 * @phpstan-type DeductionLine array{name: string, method: string, rate: string|null, amount: int}
 * @phpstan-type PayBreakdown array{salary: int, adjustment: int, gross: int, deductions: list<DeductionLine>, totalDeductions: int, net: int}
 */
class CalculatePay
{
    /**
     * Every kind of deduction, in payslip order, loaded once per request.
     *
     * @return Collection<int, DeductionType>
     */
    public function types(): Collection
    {
        return once(fn (): Collection => DeductionType::query()->ordered()->get());
    }

    /**
     * The deductions that apply to the staff member, from their current
     * setup, leaving out those that are not applicable or not set up.
     *
     * @return list<DeductionLine>
     */
    public function deductionsFor(User $user, int $salary): array
    {
        $setup = $user->relationLoaded('staffDeductions') ? $user->staffDeductions : $user->staffDeductions()->get();
        $setupByType = $setup->keyBy('deduction_type_id');
        $lines = [];

        foreach ($this->types() as $type) {
            /** @var StaffDeduction|null $deduction */
            $deduction = $setupByType->get($type->id);

            if ($deduction === null || $deduction->method === DeductionMethod::NotApplicable) {
                continue;
            }

            $lines[] = [
                'name' => $type->name,
                'method' => $deduction->method->value,
                'rate' => $deduction->method === DeductionMethod::Percentage ? (string) $deduction->rate : null,
                'amount' => $deduction->amountFor($salary),
            ];
        }

        return $lines;
    }

    /**
     * The statutory deductions not yet set up for the staff member, by name.
     *
     * @return list<string>
     */
    public function missingStatutory(User $user): array
    {
        $setup = $user->relationLoaded('staffDeductions') ? $user->staffDeductions : $user->staffDeductions()->get();
        $setUp = $setup->pluck('deduction_type_id')->all();

        return array_values($this->types()
            ->filter(fn (DeductionType $type): bool => $type->isStatutory() && ! in_array($type->id, $setUp, true))
            ->map(fn (DeductionType $type): string => $type->name)
            ->all());
    }

    /**
     * The full breakdown for a salary, an adjustment and deductions.
     *
     * @param  list<DeductionLine>  $deductions
     * @return PayBreakdown
     */
    public static function breakdown(int $salary, int $adjustment, array $deductions): array
    {
        $totalDeductions = array_sum(array_column($deductions, 'amount'));
        $gross = $salary + $adjustment;

        return [
            'salary' => $salary,
            'adjustment' => $adjustment,
            'gross' => $gross,
            'deductions' => $deductions,
            'totalDeductions' => $totalDeductions,
            'net' => $gross - $totalDeductions,
        ];
    }

    /**
     * How a deduction is worked out, in words, such as "8% of salary".
     *
     * @param  DeductionLine  $line
     */
    public static function basis(array $line): ?string
    {
        return $line['method'] === DeductionMethod::Percentage->value && $line['rate'] !== null
            ? rtrim(rtrim($line['rate'], '0'), '.').'% of salary'
            : null;
    }
}
