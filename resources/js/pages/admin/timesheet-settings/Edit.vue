<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { CalendarClock, TriangleAlert, Users } from '@lucide/vue';
import { computed } from 'vue';
import AdminField from '@/components/admin/AdminField.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import { Spinner } from '@/components/ui/spinner';
import { usePermissions } from '@/composables/usePermissions';
import { index as staffAccounts } from '@/routes/admin/staff';
import { edit, update } from '@/routes/admin/timesheet-settings';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Timesheet settings', href: edit() }],
    },
});

const props = defineProps<{
    settings: { submission_day: number; reminder_days: number };
    /** Last month and its deadline, to show what the settings mean. */
    example: { month: string; deadline: string };
    reviewers: {
        id: number;
        name: string;
        department: string | null;
        /** Who reviews their timesheets, or null when nobody does. */
        reviewer: string | null;
        /** Whether that is an assigned reviewer rather than the line manager. */
        isAssigned: boolean;
    }[];
    /** Administrators who can finalise submitted timesheets. */
    finalisers: string[];
}>();

const { can } = usePermissions();

const form = useForm({ ...props.settings });

const save = (): void => {
    form.put(update.url(), { preserveScroll: true });
};

const withoutReviewer = computed(() =>
    props.reviewers.filter((member) => member.reviewer === null),
);
</script>

<template>
    <Head title="Timesheet settings" />

    <div>
        <PortalPageHeader eyebrow="Admin" title="Timesheet settings">
            <p>
                When monthly timesheets are due, when reviewing officers are
                reminded, and who reviews and finalises them.
            </p>
        </PortalPageHeader>

        <div class="portal-container space-y-10 py-8 sm:py-10">
            <PortalPanel title="Deadline and reminders" :icon="CalendarClock">
                <template #description>
                    Timesheets are prepared monthly, the same period as payroll.
                    Each staff member's timesheet is built automatically from
                    what they record.
                </template>
                <form class="grid max-w-2xl gap-6" @submit.prevent="save">
                    <AdminField
                        id="submission-day"
                        label="Submit by this day of the following month"
                        :hint="`From the 1st to the 28th. As saved now, timesheets for ${example.month} are due by ${example.deadline}.`"
                        :error="form.errors.submission_day"
                    >
                        <input
                            id="submission-day"
                            v-model.number="form.submission_day"
                            type="number"
                            min="1"
                            max="28"
                            required
                            class="portal-input w-28 tabular-nums"
                        />
                    </AdminField>
                    <AdminField
                        id="reminder-days"
                        label="Remind reviewing officers this many days before"
                        hint="They are also reminded on the deadline, the day after it, and weekly while any timesheets are outstanding. 0 sends no early reminder."
                        :error="form.errors.reminder_days"
                    >
                        <input
                            id="reminder-days"
                            v-model.number="form.reminder_days"
                            type="number"
                            min="0"
                            max="14"
                            required
                            class="portal-input w-28 tabular-nums"
                        />
                    </AdminField>
                    <div>
                        <SiteButton type="submit" :disabled="form.processing">
                            <Spinner v-if="form.processing" />
                            Save settings
                        </SiteButton>
                    </div>
                </form>
            </PortalPanel>

            <PortalPanel title="Who reviews and finalises" :icon="Users">
                <template #description>
                    Each staff member's timesheet is reviewed, approved and
                    submitted by their timesheet reviewer, or by their line
                    manager when no reviewer is set. Change either on the
                    <a
                        v-if="can('staff.view')"
                        :href="staffAccounts.url()"
                        class="font-semibold underline"
                        >Staff accounts</a
                    ><template v-else>Staff accounts</template> page.
                </template>

                <div class="space-y-6">
                    <p>
                        <span class="font-semibold">Finalised by:</span>
                        {{
                            finalisers.length
                                ? finalisers.join(', ')
                                : 'nobody yet. Give an administrator the "Finalise submitted timesheets" permission.'
                        }}
                    </p>

                    <p
                        v-if="withoutReviewer.length"
                        class="flex items-start gap-2 text-sun-700 dark:text-sun-300"
                    >
                        <TriangleAlert class="mt-0.5 size-4 shrink-0" />
                        {{ withoutReviewer.length }}
                        {{
                            withoutReviewer.length === 1
                                ? 'person has'
                                : 'people have'
                        }}
                        no line manager or timesheet reviewer, so nobody is
                        reminded about their timesheet. An administrator who
                        reviews attendance can still review it.
                    </p>

                    <div class="overflow-x-auto border-y border-border">
                        <table class="w-full min-w-[36rem] text-left">
                            <thead
                                class="bg-secondary font-display text-[0.85rem] font-bold tracking-[0.1em] uppercase"
                            >
                                <tr>
                                    <th class="px-4 py-3">Staff member</th>
                                    <th class="px-4 py-3">Unit</th>
                                    <th class="px-4 py-3">Reviewed by</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr
                                    v-for="member in reviewers"
                                    :key="member.id"
                                >
                                    <td class="px-4 py-3 font-semibold">
                                        {{ member.name }}
                                    </td>
                                    <td class="px-4 py-3 text-muted-foreground">
                                        {{ member.department ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <template v-if="member.reviewer">
                                            {{ member.reviewer }}
                                            <span
                                                class="text-[0.9rem] text-muted-foreground"
                                                >({{
                                                    member.isAssigned
                                                        ? 'timesheet reviewer'
                                                        : 'line manager'
                                                }})</span
                                            >
                                        </template>
                                        <span
                                            v-else
                                            class="text-sun-700 dark:text-sun-300"
                                            >Nobody set</span
                                        >
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </PortalPanel>
        </div>
    </div>
</template>
