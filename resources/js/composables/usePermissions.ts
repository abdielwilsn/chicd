import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * What the signed-in user may do, from the permissions shared by
 * HandleInertiaRequests. The server checks every action again; this only
 * decides what to show.
 */
export function usePermissions() {
    const page = usePage();

    const permissions = computed(
        () => new Set(page.props.auth.permissions ?? []),
    );

    const can = (permission: string): boolean =>
        permissions.value.has(permission);

    const isSuperAdmin = computed(
        () => page.props.auth.user?.role === 'super_admin',
    );

    return { can, isSuperAdmin };
}
