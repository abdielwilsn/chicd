<?php

namespace App\Enums;

/**
 * The kinds of request staff send for approval. Each has its own reviewing
 * and approving officers.
 */
enum RequestCategory: string
{
    case Leave = 'leave';
    case Absence = 'absence';
    case Permission = 'permission';

    /**
     * Human-readable label shown in the staff portal.
     */
    public function label(): string
    {
        return match ($this) {
            self::Leave => 'Leave',
            self::Absence => 'Absence',
            self::Permission => 'Permission',
        };
    }

    /**
     * The label for one request of this kind.
     */
    public function requestLabel(): string
    {
        return match ($this) {
            self::Leave => 'Leave application',
            self::Absence => 'Absence request',
            self::Permission => 'Permission request',
        };
    }
}
