<?php

namespace App\Enums;

/**
 * Access levels, lowest first.
 *
 * The Owner and Chief Admins have full access. The Owner can add and remove
 * administrators at every level; a Chief Admin can do the same for every
 * level except the Owner, whose account they cannot change, disable or
 * demote. Other administrators can do only what their permissions allow
 * (see Permission). Staff use the staff portal only.
 */
enum UserRole: string
{
    case Staff = 'staff';
    case Admin = 'admin';
    case ChiefAdmin = 'chief_admin';
    case Owner = 'owner';

    /**
     * Human-readable label shown in the staff portal.
     */
    public function label(): string
    {
        return match ($this) {
            self::Staff => 'Staff',
            self::Admin => 'Administrator',
            self::ChiefAdmin => 'Chief Admin',
            self::Owner => 'Owner',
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
            self::ChiefAdmin => 'Full access, including adding and removing other Chief Admins and administrators. Cannot change the Owner account.',
            self::Owner => 'Full access, including adding and removing administrators at every level. Only an Owner can change an Owner account.',
        };
    }

    /**
     * The level's place in the order, lowest first.
     */
    public function rank(): int
    {
        return match ($this) {
            self::Staff => 0,
            self::Admin => 1,
            self::ChiefAdmin => 2,
            self::Owner => 3,
        };
    }

    /**
     * Whether the level has every permission.
     */
    public function hasFullAccess(): bool
    {
        return $this === self::ChiefAdmin || $this === self::Owner;
    }
}
