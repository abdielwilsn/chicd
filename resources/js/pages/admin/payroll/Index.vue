<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ChevronLeft,
    ChevronRight,
    FileDown,
    TriangleAlert,
} from '@lucide/vue';
import { reactive, watch } from 'vue';
import DeductionTypesPanel from '@/components/admin/DeductionTypesPanel.vue';
import InputError from '@/components/InputError.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import StatusBadge from '@/components/staff/StatusBadge.vue';
import {
    approve,
    index,
    pay,
    payslip,
    reopen,
    update,
} from '@/routes/admin/payroll';
import { usePermissions } from '@/composables/usePermissions';
import { show as showTimesheet } from '@/routes/admin/timesheets';
import type { DeductionType, PayrollRow } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Payroll', href: index() }],
    },
});

const props = defineProps<{
    month: string;
    monthLabel: string;
    previousMonth: string;
    nextMonth: string | null;
    staff: PayrollRow[];
    totals: { pending: number; approved: number; paid: number };
    deductionTypes: DeductionType[];
}>();

const { can } = usePermissions();

type Draft = { adjustment: string; note: string };

/** The adjustment being typed for each staff member, keyed by id. */
const drafts = reactive<Record<number, Draft>>({});
const rowErrors = reactive<Record<number, string | undefined>>({});

watch(
    () => props.staff,
    (rows) => {
        for (const row of rows) {
            drafts[row.id] = {
                adjustment:
                    row.adjustment === null ? '' : String(row.adjustment),
                note: row.adjustmentNote ?? '',
            };
        }
    },
    { immediate: true },
);

const options = (row: PayrollRow) => ({
    preserveScroll: true,
    onError: (errors: Record<string, string>) => {
        rowErrors[row.id] =
            errors.payroll ?? errors.note ?? errors.adjustment ?? undefined;
    },
    onSuccess: () => {
        rowErrors[row.id] = undefined;
    },
});

const route = (row: PayrollRow) => ({ user: row.id, month: props.month });

const saveAdjustment = (row: PayrollRow): void => {
    router.patch(
        update.url(route(row)),
        {
            adjustment: drafts[row.id].adjustment,
            note: drafts[row.id].note,
        },
        options(row),
    );
};

const approvePay = (row: PayrollRow): void => {
    router.post(approve.url(route(row)), {}, options(row));
};

const markPaid = (row: PayrollRow): void => {
    if (
        !window.confirm(
            `Mark ${row.netPay} as paid to ${row.name}? This cannot be undone.`,
        )
    ) {
        return;
    }

    router.post(pay.url(route(row)), {}, options(row));
};

const moveBackToPending = (row: PayrollRow): void => {
    router.delete(reopen.url(route(row)), options(row));
};
</script>

<template>
    <Head title="Payroll" />

    <div>
        <PortalPageHeader eyebrow="Admin only" title="Payroll">
            <p>
                Pay for {{ monthLabel }}: {{ totals.pending }} pending,
                {{ totals.approved }} approved, {{ totals.paid }} paid.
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

        <div class="portal-container space-y-4 py-8 sm:py-10">
            <p class="text-muted-foreground">
                Gross pay is the monthly salary plus the attendance adjustment
                (negative for a deduction). Net pay is gross pay less the
                deductions in each staff member's salary setup. Pay can be
                approved once the month's timesheet is finalised; the salary and
                deductions are then fixed for that month, and the payslip
                appears under the staff member's payslips.
            </p>

            <ul class="divide-y divide-border border-y border-border bg-card">
                <li
                    v-for="row in staff"
                    :key="row.id"
                    class="grid gap-x-8 gap-y-4 px-4 py-5 md:grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)] 2xl:grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)_16rem]"
                >
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-heading text-lg font-bold">{{
                                row.name
                            }}</span>
                            <StatusBadge
                                :status="row.status"
                                :label="row.statusLabel"
                            />
                        </div>
                        <Link
                            :href="showTimesheet({ user: row.id, month })"
                            class="block text-[0.95rem] text-brand-700 underline-offset-4 hover:underline dark:text-brand-200"
                        >
                            Timesheet: {{ row.timesheetLabel }}
                        </Link>
                        <p class="text-[0.9rem] text-muted-foreground">
                            {{ row.attendance.lateDays }} late ·
                            {{ row.attendance.absentDays }} absent ·
                            {{ row.attendance.leaveDays }} on leave, of
                            {{ row.attendance.workingDays }} working days
                        </p>
                        <p
                            v-if="row.approvedOn"
                            class="text-[0.9rem] text-muted-foreground"
                        >
                            Approved {{ row.approvedOn }} by
                            {{ row.approvedBy ?? 'an admin' }}
                            <template v-if="row.paidOn">
                                · paid {{ row.paidOn }} by
                                {{ row.paidBy ?? 'an admin' }}</template
                            >
                        </p>
                    </div>

                    <div class="min-w-0 space-y-2">
                        <!-- Figures wrap onto a new line rather than overlap. -->
                        <dl
                            class="grid grid-cols-[repeat(auto-fit,minmax(8rem,1fr))] gap-3 text-[0.95rem]"
                        >
                            <div>
                                <dt class="text-muted-foreground">Salary</dt>
                                <dd
                                    class="font-semibold whitespace-nowrap tabular-nums"
                                >
                                    {{ row.monthlySalary ?? 'Not set' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">
                                    Adjustment
                                </dt>
                                <dd
                                    class="font-semibold whitespace-nowrap tabular-nums"
                                >
                                    {{ row.adjustmentLabel ?? '—' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">
                                    Deductions
                                </dt>
                                <dd
                                    class="font-semibold whitespace-nowrap tabular-nums"
                                >
                                    {{ row.totalDeductions ?? '—' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">Net pay</dt>
                                <dd
                                    class="font-semibold whitespace-nowrap tabular-nums"
                                >
                                    {{ row.netPay ?? '—' }}
                                </dd>
                            </div>
                        </dl>
                        <p
                            v-if="row.deductions.length"
                            class="text-[0.9rem] text-muted-foreground"
                        >
                            <template
                                v-for="(deduction, index) in row.deductions"
                                :key="deduction.name"
                                ><template v-if="index > 0"> · </template
                                >{{ deduction.name }} {{ deduction.amount
                                }}<template v-if="deduction.basis">
                                    ({{ deduction.basis }})</template
                                ></template
                            >
                        </p>
                        <p
                            v-if="
                                row.adjustmentNote && row.status !== 'pending'
                            "
                            class="text-[0.9rem] text-muted-foreground"
                        >
                            {{ row.adjustmentNote }}
                        </p>
                        <form
                            v-if="row.status === 'pending'"
                            class="flex flex-wrap items-end gap-2"
                            @submit.prevent="saveAdjustment(row)"
                        >
                            <div class="w-32">
                                <label
                                    :for="`adjustment-${row.id}`"
                                    class="text-[0.85rem] text-muted-foreground"
                                    >Adjustment (₦)</label
                                >
                                <input
                                    :id="`adjustment-${row.id}`"
                                    v-model="drafts[row.id].adjustment"
                                    type="number"
                                    step="0.01"
                                    placeholder="0"
                                    class="portal-input py-2 tabular-nums"
                                />
                            </div>
                            <div class="min-w-40 flex-1">
                                <label
                                    :for="`adjustment-note-${row.id}`"
                                    class="text-[0.85rem] text-muted-foreground"
                                    >Reason</label
                                >
                                <input
                                    :id="`adjustment-note-${row.id}`"
                                    v-model="drafts[row.id].note"
                                    type="text"
                                    placeholder="e.g. 2 unexplained absences"
                                    class="portal-input py-2"
                                />
                            </div>
                            <SiteButton
                                type="submit"
                                size="sm"
                                variant="outline"
                            >
                                Save
                            </SiteButton>
                        </form>
                    </div>

                    <!--
                        Below the figures until the screen is wide enough for
                        a column of its own, so long notes never squeeze them.
                    -->
                    <div
                        class="flex flex-wrap items-start gap-x-5 gap-y-2 md:col-span-2 2xl:col-span-1 2xl:flex-col 2xl:items-end"
                    >
                        <template v-if="row.status === 'pending'">
                            <SiteButton
                                type="button"
                                size="sm"
                                :disabled="row.approvalBlockers.length > 0"
                                @click="approvePay(row)"
                            >
                                Approve pay
                            </SiteButton>
                            <ul
                                v-if="row.approvalBlockers.length"
                                class="min-w-0 flex-1 basis-72 space-y-0.5 text-[0.85rem] text-muted-foreground 2xl:w-full 2xl:flex-none 2xl:basis-auto"
                            >
                                <li
                                    v-for="blocker in row.approvalBlockers"
                                    :key="blocker"
                                    class="flex gap-1.5"
                                >
                                    <TriangleAlert
                                        class="mt-0.5 size-3.5 shrink-0 text-sun-700"
                                    />
                                    {{ blocker }}
                                </li>
                            </ul>
                        </template>
                        <template v-else-if="row.status === 'approved'">
                            <SiteButton
                                type="button"
                                size="sm"
                                variant="donate"
                                @click="markPaid(row)"
                            >
                                Mark as paid
                            </SiteButton>
                            <button
                                type="button"
                                class="text-[0.9rem] font-semibold text-brand-700 hover:underline dark:text-brand-200"
                                @click="moveBackToPending(row)"
                            >
                                Move back to Pending
                            </button>
                        </template>
                        <a
                            v-if="row.status !== 'pending'"
                            :href="payslip.url(route(row))"
                            class="inline-flex items-center gap-1.5 text-[0.9rem] font-semibold text-brand-700 hover:underline dark:text-brand-200"
                        >
                            <FileDown class="size-4" />
                            Payslip (PDF)
                        </a>
                        <InputError :message="rowErrors[row.id]" />
                    </div>
                </li>
            </ul>

            <DeductionTypesPanel
                v-if="can('salaries.configure')"
                class="mt-10"
                :types="deductionTypes"
            />
        </div>
    </div>
</template>
