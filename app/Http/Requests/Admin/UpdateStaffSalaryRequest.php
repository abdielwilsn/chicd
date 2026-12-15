<?php

namespace App\Http\Requests\Admin;

use App\Enums\DeductionMethod;
use App\Models\DeductionType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A staff member's salary setup: their monthly salary and how each deduction
 * applies to them. Changes apply from the next pay approved; pay already
 * approved keeps what it was approved with.
 */
class UpdateStaffSalaryRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. The salary and
     * fixed amounts are in naira; a percentage is of the monthly salary.
     * Leave the salary empty to clear it, and a deduction's method empty to
     * leave it not set up.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'monthly_salary' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000000'],
            'deductions' => ['sometimes', 'array'],
            'deductions.*.deduction_type_id' => ['required', 'integer', 'distinct', Rule::exists(DeductionType::class, 'id')],
            'deductions.*.method' => ['nullable', Rule::enum(DeductionMethod::class)],
            'deductions.*.value' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * A percentage needs a rate of at most 100 with up to three decimal
     * places; a fixed amount needs an amount in naira and kobo.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $names = DeductionType::query()->pluck('name', 'id');

                foreach ($this->input('deductions', []) as $index => $deduction) {
                    $method = DeductionMethod::tryFrom((string) ($deduction['method'] ?? ''));
                    $value = $deduction['value'] ?? null;
                    $name = $names[$deduction['deduction_type_id']] ?? 'this deduction';

                    if ($method === DeductionMethod::Percentage && ($value === null || $value === '' || (float) $value > 100 || ! preg_match('/^\d+(\.\d{1,3})?$/', (string) $value))) {
                        $validator->errors()->add("deductions.{$index}.value", "Enter the {$name} rate as a percentage from 0 to 100, with up to three decimal places.");
                    } elseif ($method === DeductionMethod::Fixed && ($value === null || $value === '' || (float) $value > 1000000000 || ! preg_match('/^\d+(\.\d{1,2})?$/', (string) $value))) {
                        $validator->errors()->add("deductions.{$index}.value", "Enter the monthly {$name} amount in naira.");
                    }
                }
            },
        ];
    }

    /**
     * The salary in kobo, or null when cleared.
     */
    public function salaryInKobo(): ?int
    {
        return $this->filled('monthly_salary') ? (int) round((float) $this->input('monthly_salary') * 100) : null;
    }

    /**
     * Whether the deductions were sent, so their setup is to be saved.
     */
    public function hasDeductions(): bool
    {
        return $this->has('deductions');
    }

    /**
     * Each deduction's setup, keyed by deduction type: null to leave it not
     * set up, otherwise the method with its rate or amount in kobo.
     *
     * @return array<int, array{method: DeductionMethod, rate: string|null, amount: int|null}|null>
     */
    public function deductionSetup(): array
    {
        $setup = [];

        foreach ($this->validated('deductions', []) as $deduction) {
            $method = DeductionMethod::tryFrom((string) ($deduction['method'] ?? ''));
            $value = $deduction['value'] ?? null;

            $setup[(int) $deduction['deduction_type_id']] = $method === null ? null : [
                'method' => $method,
                'rate' => $method === DeductionMethod::Percentage ? (string) $value : null,
                'amount' => $method === DeductionMethod::Fixed ? (int) round((float) $value * 100) : null,
            ];
        }

        return $setup;
    }
}
