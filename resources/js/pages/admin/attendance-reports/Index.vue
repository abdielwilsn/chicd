<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Building2, FileSearch, Route } from '@lucide/vue';
import { computed, reactive } from 'vue';
import AdminField from '@/components/admin/AdminField.vue';
import ColleaguePicker from '@/components/admin/ColleaguePicker.vue';
import InputError from '@/components/InputError.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import AttendanceSummaryPanel from '@/components/staff/AttendanceSummaryPanel.vue';
import DownloadLinks from '@/components/staff/DownloadLinks.vue';
import PortalEmptyState from '@/components/staff/PortalEmptyState.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import { formatMinutes } from '@/lib/duration';
import { index as attendanceOverview } from '@/routes/admin/attendance';
import { download, index } from '@/routes/admin/attendance-reports';
import type {
    AdminFieldActivity,
    AdminOfficeAttendance,
    AttendanceSummary,
    Colleague,
    TimesheetTotals,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Staff attendance', href: attendanceOverview() },
            { title: 'Attendance reports', href: index() },
        ],
    },
});

const props = defineProps<{
    staff: Colleague[];
    filters: { staff: number | null; from: string; to: string };
    today: string;
    canDownload: boolean;
    report: {
        staff: { id: number; name: string; email: string };
        periodLabel: string;
        totals: TimesheetTotals;
        attendance: AttendanceSummary;
        days: {
            date: string;
            label: string;
            officeAttendances: AdminOfficeAttendance[];
            fieldActivities: AdminFieldActivity[];
        }[];
    } | null;
}>();

const filters = reactive({
    staff: props.filters.staff,
    from: props.filters.from,
    to: props.filters.to,
});

const show = (): void => {
    router.get(
        index.url(),
        { staff: filters.staff, from: filters.from, to: filters.to },
        { preserveState: true, preserveScroll: true },
    );
};

const downloadUrl = (format: 'pdf' | 'csv'): string =>
    props.report
        ? download.url(
              { user: props.report.staff.id, format },
              {
                  query: { from: props.filters.from, to: props.filters.to },
              },
          )
        : '#';

const totals = computed(() =>
    props.report
        ? [
              {
                  label: 'Days worked',
                  value: String(props.report.totals.daysWorked),
              },
              {
                  label: 'Office time',
                  value: formatMinutes(props.report.totals.officeMinutes),
              },
              {
                  label: 'Field time',
                  value: formatMinutes(props.report.totals.fieldMinutes),
              },
              {
                  label: 'Outside an approved location',
                  value: String(props.report.totals.flaggedClockings),
              },
          ]
        : [],
);
</script>

<template>
    <Head title="Attendance reports" />

    <div>
        <PortalPageHeader eyebrow="Admin" title="Attendance reports">
            <p>
                Any staff member's attendance over a period you choose, up to a
                year. Monthly timesheets and consolidated monthly reports,
                including past months, are on the Staff attendance page.
            </p>
        </PortalPageHeader>

        <div class="portal-container space-y-10 py-8 sm:py-10">
            <form
                class="grid gap-5 border border-border bg-card p-5 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-end"
                @submit.prevent="show"
            >
                <AdminField
                    id="report-staff"
                    label="Staff member"
                    :error="$page.props.errors.staff"
                >
                    <ColleaguePicker
                        id="report-staff"
                        v-model="filters.staff"
                        :colleagues="staff"
                    />
                </AdminField>
                <AdminField id="report-from" label="From">
                    <input
                        id="report-from"
                        v-model="filters.from"
                        type="date"
                        required
                        :max="today"
                        class="portal-input"
                    />
                </AdminField>
                <AdminField id="report-to" label="To">
                    <input
                        id="report-to"
                        v-model="filters.to"
                        type="date"
                        required
                        :max="today"
                        class="portal-input"
                    />
                </AdminField>
                <SiteButton type="submit" :disabled="!filters.staff">
                    <FileSearch />
                    Show report
                </SiteButton>
                <div class="sm:col-span-4">
                    <InputError :message="$page.props.errors.from" />
                    <InputError :message="$page.props.errors.to" />
                </div>
            </form>

            <template v-if="report">
                <section class="space-y-5">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <h2 class="font-heading text-2xl font-bold">
                                {{ report.staff.name }}
                            </h2>
                            <p class="text-muted-foreground">
                                {{ report.periodLabel }}
                            </p>
                        </div>
                        <DownloadLinks
                            v-if="canDownload"
                            :pdf-url="downloadUrl('pdf')"
                            :csv-url="downloadUrl('csv')"
                        />
                    </div>

                    <dl
                        class="grid grid-cols-2 gap-px border border-border bg-border sm:grid-cols-4"
                    >
                        <div
                            v-for="total in totals"
                            :key="total.label"
                            class="bg-card px-4 py-3"
                        >
                            <dt
                                class="font-display text-[0.85rem] font-bold tracking-[0.12em] text-muted-foreground uppercase"
                            >
                                {{ total.label }}
                            </dt>
                            <dd
                                class="font-heading text-2xl font-bold tabular-nums"
                            >
                                {{ total.value }}
                            </dd>
                        </div>
                    </dl>

                    <AttendanceSummaryPanel :attendance="report.attendance" />
                </section>

                <section class="space-y-3">
                    <h2 class="font-heading text-2xl font-bold">Records</h2>
                    <ol
                        v-if="report.days.length"
                        class="divide-y divide-border border-y border-border bg-card"
                    >
                        <li
                            v-for="day in report.days"
                            :key="day.date"
                            class="px-4 py-4 sm:px-5"
                        >
                            <h3 class="font-heading font-bold">
                                {{ day.label }}
                            </h3>
                            <ul class="mt-2 space-y-1.5 text-[0.95rem]">
                                <li
                                    v-for="attendance in day.officeAttendances"
                                    :key="`office-${attendance.id}`"
                                    class="flex flex-wrap items-center gap-x-3"
                                >
                                    <span
                                        class="flex items-center gap-1.5 font-semibold text-sun-700 dark:text-sun-300"
                                    >
                                        <Building2 class="size-4" />
                                        Office
                                    </span>
                                    <span class="tabular-nums"
                                        >{{ attendance.clocked_in_time }}–{{
                                            attendance.clocked_out_time ??
                                            'not clocked out'
                                        }}</span
                                    >
                                    <span
                                        v-if="attendance.minutes !== null"
                                        class="text-muted-foreground"
                                        >{{
                                            formatMinutes(attendance.minutes)
                                        }}</span
                                    >
                                    <span
                                        v-if="attendance.location_review"
                                        class="text-[0.9rem]"
                                        :class="
                                            attendance.location_review ===
                                            'approved'
                                                ? 'text-muted-foreground'
                                                : 'text-destructive'
                                        "
                                    >
                                        Outside an approved location:
                                        {{
                                            attendance.location_review ===
                                            'approved'
                                                ? 'approved'
                                                : attendance.location_review ===
                                                    'declined'
                                                  ? 'declined, not counted'
                                                  : 'awaiting review, not counted'
                                        }}
                                    </span>
                                </li>
                                <li
                                    v-for="activity in day.fieldActivities"
                                    :key="`field-${activity.id}`"
                                    class="flex flex-wrap items-center gap-x-3"
                                >
                                    <span
                                        class="flex items-center gap-1.5 font-semibold text-forest-700 dark:text-forest-100"
                                    >
                                        <Route class="size-4" />
                                        Field
                                    </span>
                                    <span class="tabular-nums"
                                        >{{ activity.started_time }}–{{
                                            activity.ended_time ?? 'not ended'
                                        }}</span
                                    >
                                    <span>{{ activity.activity }}</span>
                                    <span
                                        v-if="activity.minutes !== null"
                                        class="text-muted-foreground"
                                        >{{
                                            formatMinutes(activity.minutes)
                                        }}</span
                                    >
                                </li>
                            </ul>
                        </li>
                    </ol>
                    <PortalEmptyState
                        v-else
                        :icon="FileSearch"
                        title="No records in this period"
                    >
                        {{ report.staff.name }} recorded no office sessions or
                        field activities between these dates.
                    </PortalEmptyState>
                </section>
            </template>

            <PortalEmptyState
                v-else
                :icon="FileSearch"
                title="Choose a staff member"
            >
                Pick someone and the dates to cover, then show the report.
            </PortalEmptyState>
        </div>
    </div>
</template>
