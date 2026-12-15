<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { FileDown } from '@lucide/vue';
import { computed } from 'vue';
import { siteButtonVariants } from '@/components/site/siteButtonVariants';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import StatusBadge from '@/components/staff/StatusBadge.vue';
import { download, index } from '@/routes/payslips';
import type { Payslip } from '@/types';

const props = defineProps<{
    payslip: Payslip;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'My payslips', href: index() },
            { title: 'Payslip', href: '#' },
        ],
    },
});

const employeeDetails = computed(() => [
    { label: 'Name', value: props.payslip.employee.name },
    { label: 'Staff ID', value: props.payslip.employee.staffNumber },
    { label: 'Job title', value: props.payslip.employee.jobTitle },
    { label: 'Department or unit', value: props.payslip.employee.department },
    { label: 'Employment type', value: props.payslip.employee.employmentType },
    { label: 'Staff category', value: props.payslip.employee.staffCategory },
]);

const attendance = computed(() => [
    { label: 'Working days', value: props.payslip.attendance.workingDays },
    { label: 'Days worked', value: props.payslip.attendance.daysWorked },
    { label: 'Days on leave', value: props.payslip.attendance.leaveDays },
    { label: 'Late days', value: props.payslip.attendance.lateDays },
    { label: 'Absent days', value: props.payslip.attendance.absentDays },
    { label: 'Public holidays', value: props.payslip.attendance.holidays },
]);
</script>

<template>
    <Head :title="`Payslip · ${payslip.monthLabel}`" />

    <div>
        <PortalPageHeader eyebrow="Payslip" :title="payslip.monthLabel">
            <p>Reference {{ payslip.reference }}</p>

            <template #actions>
                <a
                    :href="download.url(payslip.month)"
                    :class="siteButtonVariants({ variant: 'donate' })"
                >
                    <FileDown />
                    Download PDF
                </a>
            </template>
        </PortalPageHeader>

        <div class="portal-container space-y-8 py-8 sm:py-10">
            <p class="flex flex-wrap items-center gap-3">
                <StatusBadge
                    :status="payslip.status"
                    :label="payslip.statusLabel"
                />
                <span class="text-muted-foreground">
                    <template v-if="payslip.paidOn"
                        >Paid on {{ payslip.paidOn }}</template
                    >
                    <template v-else
                        >Approved on {{ payslip.approvedOn }}, awaiting
                        payment</template
                    >
                </span>
            </p>

            <PortalPanel title="Pay">
                <dl class="max-w-xl divide-y divide-border">
                    <div class="flex justify-between gap-4 py-3">
                        <dt>Monthly salary</dt>
                        <dd class="tabular-nums">{{ payslip.salary }}</dd>
                    </div>
                    <div
                        v-if="payslip.adjustment"
                        class="flex justify-between gap-4 py-3"
                    >
                        <dt>
                            {{ payslip.adjustment.label }}
                            <span
                                v-if="payslip.adjustment.note"
                                class="block text-[0.9rem] text-muted-foreground"
                                >{{ payslip.adjustment.note }}</span
                            >
                        </dt>
                        <dd class="tabular-nums">
                            {{ payslip.adjustment.isDeduction ? '−' : '+' }}
                            {{ payslip.adjustment.amount }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 py-3 font-semibold">
                        <dt>Gross pay</dt>
                        <dd class="tabular-nums">{{ payslip.grossPay }}</dd>
                    </div>
                    <div
                        v-for="deduction in payslip.deductions"
                        :key="deduction.name"
                        class="flex justify-between gap-4 py-3"
                    >
                        <dt>
                            {{ deduction.name }}
                            <span
                                v-if="deduction.basis"
                                class="block text-[0.9rem] text-muted-foreground"
                                >{{ deduction.basis }}</span
                            >
                        </dt>
                        <dd class="tabular-nums">− {{ deduction.amount }}</dd>
                    </div>
                    <div
                        v-if="payslip.deductions.length"
                        class="flex justify-between gap-4 py-3 font-semibold"
                    >
                        <dt>Total deductions</dt>
                        <dd class="tabular-nums">
                            − {{ payslip.totalDeductions }}
                        </dd>
                    </div>
                    <div
                        class="flex justify-between gap-4 border-t-2 border-brand-700 py-3 font-display text-2xl font-bold"
                    >
                        <dt>Net pay</dt>
                        <dd class="tabular-nums">{{ payslip.netPay }}</dd>
                    </div>
                </dl>
            </PortalPanel>

            <div class="grid gap-8 lg:grid-cols-2">
                <PortalPanel title="Employee">
                    <dl class="divide-y divide-border">
                        <div
                            v-for="detail in employeeDetails"
                            :key="detail.label"
                            class="flex justify-between gap-4 py-2.5"
                        >
                            <dt class="text-muted-foreground">
                                {{ detail.label }}
                            </dt>
                            <dd class="text-right">
                                {{ detail.value ?? 'Not recorded' }}
                            </dd>
                        </div>
                    </dl>
                </PortalPanel>

                <PortalPanel :title="`Attendance in ${payslip.monthLabel}`">
                    <dl class="divide-y divide-border">
                        <div
                            v-for="figure in attendance"
                            :key="figure.label"
                            class="flex justify-between gap-4 py-2.5"
                        >
                            <dt class="text-muted-foreground">
                                {{ figure.label }}
                            </dt>
                            <dd class="tabular-nums">{{ figure.value }}</dd>
                        </div>
                    </dl>
                </PortalPanel>
            </div>
        </div>
    </div>
</template>
