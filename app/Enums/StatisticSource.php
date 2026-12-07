<?php

namespace App\Enums;

use App\Models\Programme;
use App\Models\Publication;
use App\Models\User;

/**
 * Website records an "at a glance" figure can be counted from, so it stays
 * up to date by itself.
 */
enum StatisticSource: string
{
    case Programmes = 'programmes';
    case Publications = 'publications';
    case StaffMembers = 'staff';

    /**
     * What is counted, as administrators see it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Programmes => 'Programmes on the website (the flagship programmes and published added ones)',
            self::Publications => 'Publications and reports on the website',
            self::StaffMembers => 'Active staff portal accounts',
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
        };
    }
}
