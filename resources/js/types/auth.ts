/** The access levels in App\\Enums\\UserRole. */
export type UserRoleValue = 'staff' | 'admin' | 'super_admin';

export type User = {
    id: number;
    name: string;
    email: string;
    role: UserRoleValue;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    /** Every permission the signed-in user has (App\\Enums\\Permission values). */
    permissions: string[];
    /** Requests waiting for the signed-in user's review. */
    reviewsWithMe: number;
    /** Whether the user reviews requests at all. */
    isReviewer: boolean;
    /** Whether the user is the reviewing officer for anyone's timesheets. */
    reviewsTimesheets: boolean;
    unreadNotifications: number;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
