<?php

namespace App\Enums;

/**
 * The category a staff member is placed in when they are added. The number
 * of active volunteers can be shown on the website (see StatisticSource).
 */
enum StaffCategory: string
{
    case Management = 'management';
    case Technical = 'technical';
    case SupportStaff = 'support_staff';
    case HumanResources = 'human_resources';
    case Volunteers = 'volunteers';

    /**
     * Human-readable label shown in the staff portal.
     */
    public function label(): string
    {
        return match ($this) {
            self::Management => 'Management',
            self::Technical => 'Technical',
            self::SupportStaff => 'Support Staff',
            self::HumanResources => 'Human Resources',
            self::Volunteers => 'Volunteers',
        };
    }

    /**
     * Every category as options for a form.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $category): array => ['value' => $category->value, 'label' => $category->label()], self::cases());
    }
}
