<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Building2,
    CalendarX2,
    ChevronLeft,
    ChevronRight,
    History,
    MessageSquareWarning,
    Pencil,
    Route,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import SiteButton from '@/components/site/SiteButton.vue';
import CapturedLocation from '@/components/staff/CapturedLocation.vue';
import CorrectionRequestCard from '@/components/staff/CorrectionRequestCard.vue';
import PortalEmptyState from '@/components/staff/PortalEmptyState.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import RecordEditDialog from '@/components/staff/RecordEditDialog.vue';
import TimesheetReviewPanel from '@/components/staff/TimesheetReviewPanel.vue';
import { formatMinutes } from '@/lib/duration';
import { index as attendanceOverview } from '@/routes/admin/attendance';
import {
    approve,
    download,
    finalise,
    reopen,
    returnMethod as returnTimesheet,
    show,
    submit,
} from '@/routes/admin/timesheets';
import { index as locationReviews } from '@/routes/location-reviews';
import AttendanceSummaryPanel from '@/components/staff/AttendanceSummaryPanel.vue';
import type {
    AttendanceSummary,
    AdminFieldActivity,
    AdminOfficeAttendance,
    CorrectionRequest,
    RecordChange,
    TimesheetReviewStatus,
    TimesheetTotals,
} from '@/types';

const props = defineProps<{
    month: string;
    monthLabel: string;
    previousMonth: string;
    nextMonth: string | null;
    staff: { id: number; name: string; email: string };
    timesheet: TimesheetReviewStatus & {
        approvalBlockers: string[];
        deadline: string;
    };
    /** What the signed-in administrator may do with this timesheet. */
    can: { review: boolean; finalise: boolean };
    totals: TimesheetTotals;
    attendance: AttendanceSummary;
    lateAfter: string;
    days: {
        date: string;
        label: string;
        officeAttendances: AdminOfficeAttendance[];
        fieldActivities: AdminFieldActivity[];
    }[];
    correctionRequests: CorrectionRequest[];
    history: RecordChange[];
    programmes: string[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Staff attendance', href: attendanceOverview() },
            { title: 'Timesheet', href: '#' },
        ],
    },
});

const isApproved = computed(() => props.timesheet.isLocked);

/** Where the review of a session outside an approved location stands. */
const locationReviewLabel = (attendance: AdminOfficeAttendance): string => {
    switch (attendance.location_review) {
        case 'approved':
            return 'Outside an approved location: approved, counts towards attendance.';
        case 'declined':
            return `Outside an approved location: declined, not counted.${attendance.location_review_note ? ` Reason: ${attendance.location_review_note}` : ''}`;
        case 'open':
            return 'Outside an approved location: reviewed after clock-out.';
        default:
            return 'Outside an approved location: awaiting the supervisor’s review, not counted yet.';
    }
};

const actions = computed(() => {
    const target = { user: props.staff.id, month: props.month };
    const isFinalised = props.timesheet.status === 'finalised';

    return {
        return: props.can.review ? returnTimesheet.url(target) : undefined,
        approve: props.can.review ? approve.url(target) : undefined,
        submit: props.can.review ? submit.url(target) : undefined,
        finalise: props.can.finalise ? finalise.url(target) : undefined,
        reopen:
            !isFinalised || props.can.finalise ? reopen.url(target) : undefined,
    };
});
const pendingRequests = computed(() =>
    props.correctionRequests.filter((request) => request.status === 'pending'),
);

const editOpen = ref(false);
const editing = ref<
    | { type: 'office_attendance'; data: AdminOfficeAttendance }
    | { type: 'field_activity'; data: AdminFieldActivity }
    | null
>(null);

function edit(
    record:
        | { type: 'office_attendance'; data: AdminOfficeAttendance }
        | { type: 'field_activity'; data: AdminFieldActivity },
): void {
    editing.value = record;
    editOpen.value = true;
}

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
        <PortalPageHeader eyebrow="Admin · Timesheet" :title="staff.name">
            <p>{{ staff.email }} · {{ monthLabel }}</p>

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
                    pdf: download.url({ user: staff.id, month, format: 'pdf' }),
                    csv: download.url({ user: staff.id, month, format: 'csv' }),
                }"
                :actions="actions"
            />

            <AttendanceSummaryPanel
                :attendance="attendance"
                :start-time-label="lateAfter"
            />

            <section v-if="correctionRequests.length" class="space-y-3">
                <h2
                    class="flex items-center gap-2 font-heading text-2xl font-bold"
                >
                    <MessageSquareWarning
                        class="size-6 text-brand-600 dark:text-brand-300"
                    />
                    Correction requests
                </h2>
                <ul
                    class="divide-y divide-border border-y border-border bg-card"
                >
                    <CorrectionRequestCard
                        v-for="request in correctionRequests"
                        :key="request.id"
                        :request="request"
                    />
                </ul>
            </section>

            <section v-for="day in days" :key="day.date" class="space-y-3">
                <h2 class="font-heading text-xl font-bold">{{ day.label }}</h2>
                <ul
                    class="divide-y divide-border border-y border-border bg-card"
                >
                    <li
                        v-for="attendance in day.officeAttendances"
                        :key="`office-${attendance.id}`"
                        class="space-y-2 px-4 py-4 sm:px-5"
                    >
                        <div
                            class="flex flex-wrap items-center gap-x-3 gap-y-1"
                        >
                            <span
                                class="flex items-center gap-1.5 font-display text-[0.85rem] font-bold tracking-[0.12em] text-sun-700 uppercase dark:text-sun-300"
                            >
                                <Building2 class="size-3.5" />
                                Office
                            </span>
                            <span class="font-heading font-bold tabular-nums"
                                >{{ attendance.clocked_in_time }}–{{
                                    attendance.clocked_out_time ?? 'still open'
                                }}</span
                            >
                            <span class="text-muted-foreground">{{
                                attendance.office ?? 'No office on record'
                            }}</span>
                            <span
                                v-if="attendance.minutes !== null"
                                class="font-display text-lg font-bold tabular-nums"
                                >{{ formatMinutes(attendance.minutes) }}</span
                            >
                            <SiteButton
                                v-if="!isApproved"
                                variant="link"
                                class="ml-auto"
                                @click="
                                    edit({
                                        type: 'office_attendance',
                                        data: attendance,
                                    })
                                "
                            >
                                <Pencil />
                                Correct
                            </SiteButton>
                        </div>
                        <CapturedLocation
                            label="Clock-in"
                            :location="attendance.clock_in_location"
                            :within-geofence="
                                attendance.clocked_in_within_geofence
                            "
                        />
                        <CapturedLocation
                            label="Clock-out"
                            :location="attendance.clock_out_location"
                            :within-geofence="
                                attendance.clocked_out_within_geofence
                            "
                        />
                        <p
                            v-if="attendance.location_review"
                            class="text-[0.9rem]"
                            :class="
                                attendance.location_review === 'declined'
                                    ? 'text-destructive'
                                    : 'text-muted-foreground'
                            "
                        >
                            {{ locationReviewLabel(attendance) }}
                            <Link
                                v-if="attendance.location_review === 'awaiting'"
                                :href="locationReviews()"
                                class="font-semibold text-brand-700 underline-offset-4 hover:underline dark:text-brand-200"
                                >Review it</Link
                            >
                        </p>
                    </li>

                    <li
                        v-for="activity in day.fieldActivities"
                        :key="`field-${activity.id}`"
                        class="space-y-2 px-4 py-4 sm:px-5"
                    >
                        <div
                            class="flex flex-wrap items-center gap-x-3 gap-y-1"
                        >
                            <span
                                class="flex items-center gap-1.5 font-display text-[0.85rem] font-bold tracking-[0.12em] text-forest-700 uppercase dark:text-forest-100"
                            >
                                <Route class="size-3.5" />
                                Field
                            </span>
                            <span class="font-heading font-bold tabular-nums"
                                >{{ activity.started_time }}–{{
                                    activity.ended_time ?? 'still open'
                                }}</span
                            >
                            <span class="font-semibold">{{
                                activity.activity
                            }}</span>
                            <span class="text-muted-foreground"
                                >{{ activity.programme }} ·
                                {{ activity.location }}</span
                            >
                            <span
                                v-if="activity.minutes !== null"
                                class="font-display text-lg font-bold tabular-nums"
                                >{{ formatMinutes(activity.minutes) }}</span
                            >
                            <SiteButton
                                v-if="!isApproved"
                                variant="link"
                                class="ml-auto"
                                @click="
                                    edit({
                                        type: 'field_activity',
                                        data: activity,
                                    })
                                "
                            >
                                <Pencil />
                                Correct
                            </SiteButton>
                        </div>
                        <p
                            v-if="activity.description"
                            class="text-[0.95rem] leading-relaxed"
                        >
                            {{ activity.description }}
                        </p>
                        <CapturedLocation
                            label="Start"
                            :location="activity.start_location"
                        />
                        <CapturedLocation
                            label="End"
                            :location="activity.end_location"
                        />
                    </li>
                </ul>
            </section>

            <PortalEmptyState
                v-if="!days.length"
                :icon="CalendarX2"
                :title="`Nothing recorded in ${monthLabel}`"
            />

            <section v-if="history.length" class="space-y-3">
                <h2
                    class="flex items-center gap-2 font-heading text-2xl font-bold"
                >
                    <History
                        class="size-6 text-brand-600 dark:text-brand-300"
                    />
                    Audit trail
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
                            <span>{{ change.record }}</span>
                            <span class="text-muted-foreground"
                                >by {{ change.changed_by }},
                                {{ change.changed_at }}</span
                            >
                        </p>
                        <ul
                            v-if="change.changes.length"
                            class="text-[0.95rem] tabular-nums"
                        >
                            <li
                                v-for="item in change.changes"
                                :key="item.field"
                            >
                                {{ item.field }}: {{ item.from }} →
                                {{ item.to }}
                            </li>
                        </ul>
                        <p class="text-[0.95rem] text-muted-foreground">
                            Reason: {{ change.reason }}
                        </p>
                    </li>
                </ul>
            </section>
        </div>

        <RecordEditDialog
            v-model:open="editOpen"
            :record="editing"
            :pending-requests="pendingRequests"
            :programmes="programmes"
        />
    </div>
</template>
