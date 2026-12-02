<?php

namespace App\Enums;

/**
 * Access levels. Super administrators can do everything. Restricted
 * administrators can do only what their permissions allow (see Permission).
 * Staff use the staff portal only.
 */
enum UserRole: string
{
    case Staff = 'staff';
    case Admin = 'admin';
    case SuperAdmin = 'super_admin';

    /**
     * Human-readable label shown in the staff portal.
     */
    public function label(): string
    {
        return match ($this) {
            self::Staff => 'Staff',
            self::Admin => 'Restricted administrator',
            self::SuperAdmin => 'Super administrator',
        };
    }

    /**
     * What the level allows, shown when choosing it.
     */
    public function description(): string
    {
        return match ($this) {
            self::Staff => 'Uses the staff portal only: attendance, requests and their own records.',
            self::Admin => 'Can do only what is ticked below.',
            self::SuperAdmin => 'Complete access to every part of the system, including other administrators\' permissions.',
        };
    }
}
