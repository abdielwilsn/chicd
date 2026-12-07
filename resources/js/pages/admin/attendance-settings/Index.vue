<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PublicHolidaysPanel from '@/components/admin/PublicHolidaysPanel.vue';
import WorkLocationsPanel from '@/components/admin/WorkLocationsPanel.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import { usePermissions } from '@/composables/usePermissions';
import { index } from '@/routes/admin/attendance-settings';
import type { Colleague, PublicHoliday, WorkLocation } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Attendance settings', href: index() }],
    },
});

defineProps<{
    locations: WorkLocation[];
    colleagues: Colleague[];
    holidays: PublicHoliday[];
}>();

const { can } = usePermissions();
</script>

<template>
    <Head title="Attendance settings" />

    <div>
        <PortalPageHeader eyebrow="Admin" title="Attendance settings">
            <p>
                Where staff may clock in, and the public holidays that are not
                working days. Each staff member's own working hours are set on
                the Staff accounts page.
            </p>
        </PortalPageHeader>

        <div class="portal-container space-y-10 py-8 sm:py-10">
            <WorkLocationsPanel
                v-if="can('work-locations.manage')"
                :locations="locations"
                :colleagues="colleagues"
            />
            <PublicHolidaysPanel
                v-if="can('working-hours.manage')"
                :holidays="holidays"
            />
        </div>
    </div>
</template>
