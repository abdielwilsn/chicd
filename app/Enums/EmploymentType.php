<?php

namespace App\Enums;

/**
 * The terms a staff member is employed on.
 */
enum EmploymentType: string
{
    case FullTime = 'full_time';
    case PartTime = 'part_time';
    case Contract = 'contract';
    case Temporary = 'temporary';
    case Nysc = 'nysc';
    case Intern = 'intern';
    case Volunteer = 'volunteer';

    /**
     * Human-readable label shown in the staff portal.
     */
    public function label(): string
    {
        return match ($this) {
            self::FullTime => 'Full-time',
            self::PartTime => 'Part-time',
            self::Contract => 'Contract',
            self::Temporary => 'Temporary',
            self::Nysc => 'NYSC corps member',
            self::Intern => 'Intern',
            self::Volunteer => 'Volunteer',
        };
    }
}
