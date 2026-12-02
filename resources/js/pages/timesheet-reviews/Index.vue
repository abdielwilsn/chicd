<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ChevronLeft,
    ChevronRight,
    FileClock,
    Send,
    TriangleAlert,
} from '@lucide/vue';
import { ref } from 'vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalEmptyState from '@/components/staff/PortalEmptyState.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import StatusBadge from '@/components/staff/StatusBadge.vue';
import { formatMinutes } from '@/lib/duration';
import { index, show, submitAll } from '@/routes/timesheet-reviews';
import type { TimesheetStatusValue } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Timesheets to review', href: index() }],
    },
});

const props = defineProps<{
    month: string;
    monthLabel: string;
    previousMonth: string;
    nextMonth: string | null;
    /** When the month's timesheets are due to be submitted. */
    deadline: string;
    staff: {
        id: number;
        name: string;
        jobTitle: string | null;
        status: TimesheetStatusValue;
        statusLabel: string;
        officeMinutes: number;
        fieldMinutes: number;
        openRecords: number;
        pendingCorrections: number;
    }[];
    approvedCount: number;
}>();

const submitting = ref(false);

function submitApproved(): void {
    if (
        !window.confirm(
            `Submit ${props.approvedCount} approved ${props.approvedCount === 1 ? 'timesheet' : 'timesheets'} for ${props.monthLabel} for finalising?`,
        )
    ) {
        return;
    }

    router.post(
        submitAll.url(props.month),
        {},
        {
            preserveScroll: true,
            onStart: () => (submitting.value = true),
            onFinish: () => (submitting.value = false),
        },
    );
}
</script>

<template>
    <Head title="Timesheets to review" />

    <div>
        <PortalPageHeader title="Timesheets to review">
            <p>
                The monthly timesheets of the staff you review. Review each one,
                return it for correction or approve it, then submit the approved
                ones by {{ deadline }}.
            </p>

            <template #actions>
                <nav
                    aria-label="Choose a month"
                    class="flex items-center gap-2"
                >
                    <SiteButton
                        :href="index.url({ query: { month: previousMonth } })"
                        variant="outline"
                        size="sm"
                        class="px-3"
                    >
                        <ChevronLeft />
                        <span class="sr-only">Previous month</span>
                    </SiteButton>
                    <span
                        class="min-w-36 text-center font-display text-xl font-bold tracking-[0.04em] uppercase"
                        >{{ monthLabel }}</span
                    >
                    <SiteButton
                        :href="
                            nextMonth
                                ? index.url({ query: { month: nextMonth } })
                                : undefined
                        "
                        :disabled="!nextMonth"
                        variant="outline"
                        size="sm"
                        class="px-3"
                    >
                        <ChevronRight />
                        <span class="sr-only">Next month</span>
                    </SiteButton>
                </nav>
            </template>
        </PortalPageHeader>

        <div class="portal-container space-y-6 py-8 sm:py-10">
            <div
                v-if="approvedCount"
                class="flex flex-wrap items-center gap-4 border-l-4 border-brand-600 bg-card px-5 py-4 ring-1 ring-border"
            >
                <p class="min-w-0 flex-1">
                    {{ approvedCount }} approved
                    {{
                        approvedCount === 1 ? 'timesheet is' : 'timesheets are'
                    }}
                    ready to submit for finalising.
                </p>
                <SiteButton
                    size="sm"
                    :disabled="submitting"
                    data-test="submit-approved"
                    @click="submitApproved"
                >
                    <Send />
                    Submit approved timesheets
                </SiteButton>
            </div>

            <div
                v-if="staff.length"
                class="overflow-x-auto border-y border-border bg-card"
            >
                <table class="w-full min-w-[44rem] text-left">
                    <thead
                        class="bg-secondary font-display text-[0.85rem] font-bold tracking-[0.1em] uppercase"
                    >
                        <tr>
                            <th class="px-4 py-3">Staff member</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Office</th>
                            <th class="px-4 py-3 text-right">Field</th>
                            <th class="px-4 py-3">To sort out first</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="person in staff" :key="person.id">
                            <td class="px-4 py-3">
                                <Link
                                    :href="show.url({ user: person.id, month })"
                                    class="font-heading font-bold text-brand-700 hover:underline dark:text-brand-200"
                                    >{{ person.name }}</Link
                                >
                                <span
                                    v-if="person.jobTitle"
                                    class="block text-[0.9rem] text-muted-foreground"
                                    >{{ person.jobTitle }}</span
                                >
                            </td>
                            <td class="px-4 py-3">
                                <StatusBadge
                                    :status="person.status"
                                    :label="person.statusLabel"
                                />
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums">
                                {{ formatMinutes(person.officeMinutes) }}
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums">
                                {{ formatMinutes(person.fieldMinutes) }}
                            </td>
                            <td class="px-4 py-3 text-[0.95rem]">
                                <span
                                    v-if="
                                        person.openRecords ||
                                        person.pendingCorrections
                                    "
                                    class="inline-flex items-center gap-1.5 text-sun-700 dark:text-sun-300"
                                >
                                    <TriangleAlert class="size-4 shrink-0" />
                                    <template v-if="person.openRecords">
                                        {{ person.openRecords }} open
                                        {{
                                            person.openRecords === 1
                                                ? 'record'
                                                : 'records'
                                        }}
                                    </template>
                                    <template
                                        v-if="
                                            person.openRecords &&
                                            person.pendingCorrections
                                        "
                                        >·</template
                                    >
                                    <template v-if="person.pendingCorrections">
                                        {{ person.pendingCorrections }}
                                        correction
                                        {{
                                            person.pendingCorrections === 1
                                                ? 'request'
                                                : 'requests'
                                        }}
                                    </template>
                                </span>
                                <span v-else class="text-muted-foreground"
                                    >Nothing</span
                                >
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <PortalEmptyState
                v-else
                :icon="FileClock"
                :title="`No timesheets to review for ${monthLabel}`"
            >
                Staff whose line manager or timesheet reviewer you are appear
                here.
            </PortalEmptyState>

            <p class="text-[0.95rem] text-muted-foreground">
                Open records and correction requests are dealt with by an
                administrator who reviews attendance. Ask them, or return the
                timesheet so the staff member can request the correction.
            </p>
        </div>
    </div>
</template>
