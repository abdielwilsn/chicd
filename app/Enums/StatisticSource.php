<?php

namespace App\Enums;

use App\Models\Programme;
use App\Models\Publication;
use App\Models\User;

/**
 * Website and staff portal records an "at a glance" figure can be counted
 * from, so it stays up to date by itself. The volunteer count comes from the
 * staff category set when each volunteer is added to the staff portal.
 */
enum StatisticSource: string
{
    case Programmes = 'programmes';
    case Publications = 'publications';
    case StaffMembers = 'staff';
    case Volunteers = 'volunteers';

    /**
     * What is counted, as administrators see it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Programmes => 'Programmes on the website (the flagship programmes and published added ones)',
            self::Publications => 'Publications and reports on the website',
            self::StaffMembers => 'Active staff portal accounts',
            self::Volunteers => 'Active volunteers (staff in the Volunteers category)',
        };
    }

    /**
     * The current count.
     */
    public function count(): int
    {
        return match ($this) {
            self::Programmes => count(FlagshipProgramme::cases()) + Programme::query()->published()->count(),
            self::Publications => Publication::query()->published()->count(),
            self::StaffMembers => User::query()->whereNull('deactivated_at')->count(),
            self::Volunteers => User::query()->whereNull('deactivated_at')->where('staff_category', StaffCategory::Volunteers)->count(),
        };
    }
}
