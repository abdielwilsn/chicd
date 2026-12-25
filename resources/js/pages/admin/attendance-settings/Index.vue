<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import FieldProgrammesPanel from '@/components/admin/FieldProgrammesPanel.vue';
import OrganisationHoursPanel from '@/components/admin/OrganisationHoursPanel.vue';
import PublicHolidaysPanel from '@/components/admin/PublicHolidaysPanel.vue';
import WorkLocationsPanel from '@/components/admin/WorkLocationsPanel.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import { usePermissions } from '@/composables/usePermissions';
import { index } from '@/routes/admin/attendance-settings';
import type {
    Colleague,
    OrganisationHoursSettings,
    PublicHoliday,
    WorkLocation,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Attendance settings', href: index() }],
    },
});

defineProps<{
    locations: WorkLocation[];
    colleagues: Colleague[];
    holidays: PublicHoliday[];
    organisationHours: OrganisationHoursSettings | null;
    fieldProgrammes: string[];
}>();

const { can } = usePermissions();
</script>

<template>
    <Head title="Attendance settings" />

    <div>
        <PortalPageHeader eyebrow="Admin" title="Attendance settings">
            <p>
                Where staff may clock in, the standard working hours, the public
                holidays, and the programmes field activities are recorded
                against. Each staff member's own working hours are set on the
                Staff accounts page.
            </p>
        </PortalPageHeader>

        <div class="portal-container space-y-10 py-8 sm:py-10">
            <WorkLocationsPanel
                v-if="can('work-locations.manage')"
                :locations="locations"
                :colleagues="colleagues"
            />
            <OrganisationHoursPanel
                v-if="organisationHours"
                :hours="organisationHours"
            />
            <PublicHolidaysPanel
                v-if="can('working-hours.manage')"
                :holidays="holidays"
            />
            <FieldProgrammesPanel
                v-if="can('working-hours.manage')"
                :programmes="fieldProgrammes"
            />
        </div>
    </div>
</template>
