<?php

namespace App\Enums;

/**
 * How a deduction is worked out for one staff member.
 */
enum DeductionMethod: string
{
    case NotApplicable = 'not_applicable';
    case Percentage = 'percentage';
    case Fixed = 'fixed';

    /**
     * Human-readable label shown to payroll administrators.
     */
    public function label(): string
    {
        return match ($this) {
            self::NotApplicable => 'Not applicable',
            self::Percentage => '% of monthly salary',
            self::Fixed => 'Fixed monthly amount',
        };
    }

    /**
     * Every method as options for a form.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $method): array => ['value' => $method->value, 'label' => $method->label()], self::cases());
    }
}
