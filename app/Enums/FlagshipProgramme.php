<?php

namespace App\Enums;

/**
 * The flagship programmes, which have their own designed pages rather than
 * being added through the admin area.
 */
enum FlagshipProgramme: string
{
    case Surl = 'surl';
    case SafeHousing = 'safe-housing';

    /**
     * The programme's name, as the website shows it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Surl => 'Show Up Ready to Learn (SURL)',
            self::SafeHousing => 'Safe Housing Programme',
        };
    }
}
