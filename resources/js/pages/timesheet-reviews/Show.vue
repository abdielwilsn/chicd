<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    CalendarX2,
    ChevronLeft,
    ChevronRight,
    History,
    MessageSquareWarning,
} from '@lucide/vue';
import { computed } from 'vue';
import SiteButton from '@/components/site/SiteButton.vue';
import AttendanceRecordList from '@/components/staff/AttendanceRecordList.vue';
import AttendanceSummaryPanel from '@/components/staff/AttendanceSummaryPanel.vue';
import PortalEmptyState from '@/components/staff/PortalEmptyState.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import StatusBadge from '@/components/staff/StatusBadge.vue';
import TimesheetReviewPanel from '@/components/staff/TimesheetReviewPanel.vue';
import { formatMinutes } from '@/lib/duration';
import {
    approve,
    download,
    index,
    returnMethod as returnTimesheet,
    show,
    submit,
} from '@/routes/timesheet-reviews';
import type {
    AttendanceSummary,
    CorrectionRequest,
    FieldActivity,
    OfficeAttendance,
    RecordChange,
    TimesheetReviewStatus,
    TimesheetTotals,
} from '@/types';

const props = defineProps<{
    month: string;
    monthLabel: string;
    previousMonth: string;
    nextMonth: string | null;
    staff: { id: number; name: string; jobTitle: string | null };
    timesheet: TimesheetReviewStatus & {
        approvalBlockers: string[];
        deadline: string;
    };
    totals: TimesheetTotals;
    attendance: AttendanceSummary;
    lateAfter: string;
    days: {
        date: string;
        label: string;
        officeAttendances: OfficeAttendance[];
        fieldActivities: FieldActivity[];
    }[];
    correctionRequests: CorrectionRequest[];
    history: RecordChange[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Timesheets to review', href: index() },
            { title: 'Timesheet', href: '#' },
        ],
    },
});

const target = computed(() => ({ user: props.staff.id, month: props.month }));

const actions = computed(() => ({
    return: returnTimesheet.url(target.value),
    approve: approve.url(target.value),
    submit: submit.url(target.value),
}));

const figures = computed(() => [
    {
        label: 'Office time',
        value: formatMinutes(props.totals.officeMinutes),
        detail: `${props.totals.officeDays} days`,
    },
    {
        label: 'Field time',
        value: formatMinutes(props.totals.fieldMinutes),
        detail: `${props.totals.fieldDays} days`,
    },
    {
        label: 'Days worked',
        value: String(props.totals.daysWorked),
        detail:
            `${props.totals.flaggedClockings} outside an approved location` +
            (props.totals.awaitingLocationReview
                ? `, ${props.totals.awaitingLocationReview} awaiting review`
                : ''),
    },
]);
</script>

<template>
    <Head :title="`${staff.name} · ${monthLabel}`" />

    <div>
        <PortalPageHeader eyebrow="Timesheet review" :title="staff.name">
            <p>
                <template v-if="staff.jobTitle"
                    >{{ staff.jobTitle }} ·
                </template>
                {{ monthLabel }}
            </p>

            <template #actions>
                <nav
                    aria-label="Choose a month"
                    class="flex items-center gap-2"
                >
                    <SiteButton
                        :href="
                            show.url({ user: staff.id, month: previousMonth })
                        "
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
                                ? show.url({ user: staff.id, month: nextMonth })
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

        <section class="border-b border-border bg-card">
            <div class="portal-container py-8">
                <dl
                    class="grid gap-y-6 sm:grid-cols-3 sm:divide-x sm:divide-border"
                >
                    <div
                        v-for="(figure, position) in figures"
                        :key="figure.label"
                        class="pr-6"
                        :class="{ 'sm:pl-8': position > 0 }"
                    >
                        <dt
                            class="font-display text-lg font-bold tracking-[0.06em] text-sun-600 uppercase"
                        >
                            {{ figure.label }}
                        </dt>
                        <dd
                            class="mt-1 font-display text-5xl leading-none font-extrabold text-brand-700 tabular-nums dark:text-brand-200"
                        >
                            {{ figure.value }}
                        </dd>
                        <dd class="mt-2 text-muted-foreground">
                            {{ figure.detail }}
                        </dd>
                    </div>
                </dl>
            </div>
        </section>

        <div class="portal-container space-y-10 py-8 sm:py-10">
            <TimesheetReviewPanel
                :timesheet="timesheet"
                :staff-name="staff.name"
                :downloads="{
                    pdf: download.url({ ...target, format: 'pdf' }),
                    csv: download.url({ ...target, format: 'csv' }),
                }"
                :actions="actions"
            />

            <AttendanceSummaryPanel
                :attendance="attendance"
                :start-time-label="lateAfter"
            />

            <section v-if="correctionRequests.length" class="space-y-3">
                <h2
                    class="flex items-center gap-2 font-heading text-xl font-bold"
                >
                    <MessageSquareWarning
                        class="size-5 text-brand-600 dark:text-brand-300"
                    />
                    Correction requests
                </h2>
                <ul
                    class="divide-y divide-border border-y border-border bg-card"
                >
                    <li
                        v-for="request in correctionRequests"
                        :key="request.id"
                        class="space-y-1.5 px-4 py-4 sm:px-5"
                    >
                        <div class="flex flex-wrap items-center gap-2">
                            <StatusBadge
                                :status="request.status"
                                :label="request.status_label"
                            />
                            <span class="font-heading font-bold">{{
                                request.work_date_label
                            }}</span>
                            <span class="text-muted-foreground"
                                >· {{ request.record }}</span
                            >
                        </div>
                        <p class="leading-relaxed">{{ request.details }}</p>
                        <p
                            v-if="request.resolution_note"
                            class="text-[0.95rem] text-muted-foreground"
                        >
                            {{ request.resolved_by ?? 'Admin' }}:
                            {{ request.resolution_note }}
                        </p>
                    </li>
                </ul>
            </section>

            <section v-for="day in days" :key="day.date" class="space-y-3">
                <h2 class="font-heading text-xl font-bold">
                    {{ day.label }}
                </h2>
                <AttendanceRecordList
                    :office-attendances="day.officeAttendances"
                    :field-activities="day.fieldActivities"
                />
            </section>

            <PortalEmptyState
                v-if="!days.length"
                :icon="CalendarX2"
                :title="`Nothing recorded in ${monthLabel}`"
            >
                {{ staff.name }} recorded no office sessions or field activities
                this month.
            </PortalEmptyState>

            <section v-if="history.length" class="space-y-3">
                <h2
                    class="flex items-center gap-2 font-heading text-2xl font-bold"
                >
                    <History
                        class="size-6 text-brand-600 dark:text-brand-300"
                    />
                    Review history
                </h2>
                <ul
                    class="divide-y divide-border border-y border-border bg-card"
                >
                    <li
                        v-for="change in history"
                        :key="change.id"
                        class="space-y-1 px-4 py-3 sm:px-5"
                    >
                        <p class="flex flex-wrap gap-x-2">
                            <span class="font-heading font-bold">{{
                                change.action
                            }}</span>
                            <span class="text-muted-foreground"
                                >by {{ change.changed_by }},
                                {{ change.changed_at }}</span
                            >
                        </p>
                        <p class="text-[0.95rem] text-muted-foreground">
                            {{ change.reason }}
                        </p>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
