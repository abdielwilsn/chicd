<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { FileDown, ReceiptText } from '@lucide/vue';
import PortalEmptyState from '@/components/staff/PortalEmptyState.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import StatusBadge from '@/components/staff/StatusBadge.vue';
import { download, index, show } from '@/routes/payslips';
import type { PayslipSummary } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'My payslips', href: index() }],
    },
});

defineProps<{
    payslips: PayslipSummary[];
}>();
</script>

<template>
    <Head title="My payslips" />

    <div>
        <PortalPageHeader title="My payslips">
            <p>
                A payslip appears here once your pay for the month is approved.
            </p>
        </PortalPageHeader>

        <div class="portal-container py-8 sm:py-10">
            <ul
                v-if="payslips.length"
                class="divide-y divide-border border-y border-border bg-card"
            >
                <li
                    v-for="payslip in payslips"
                    :key="payslip.month"
                    class="flex flex-wrap items-center gap-x-6 gap-y-2 px-4 py-4 sm:px-5"
                >
                    <div class="min-w-0 flex-1">
                        <Link
                            :href="show.url(payslip.month)"
                            class="font-heading text-lg font-bold text-brand-700 hover:underline dark:text-brand-200"
                            >{{ payslip.monthLabel }}</Link
                        >
                        <p class="text-[0.95rem] text-muted-foreground">
                            <template v-if="payslip.paidOn"
                                >Paid on {{ payslip.paidOn }}</template
                            >
                            <template v-else
                                >Approved, awaiting payment</template
                            >
                        </p>
                    </div>
                    <StatusBadge
                        :status="payslip.status"
                        :label="payslip.statusLabel"
                    />
                    <span
                        class="w-40 text-right font-display text-xl font-bold tabular-nums"
                        >{{ payslip.netPay }}</span
                    >
                    <a
                        :href="download.url(payslip.month)"
                        class="inline-flex items-center gap-1.5 font-semibold text-brand-700 hover:underline dark:text-brand-200"
                    >
                        <FileDown class="size-4" />
                        PDF
                        <span class="sr-only"
                            >payslip for {{ payslip.monthLabel }}</span
                        >
                    </a>
                </li>
            </ul>

            <PortalEmptyState
                v-else
                :icon="ReceiptText"
                title="No payslips yet"
            >
                Your first payslip appears here once your pay for a month is
                approved.
            </PortalEmptyState>
        </div>
    </div>
</template>
