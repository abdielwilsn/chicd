<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Download, FileSpreadsheet, X } from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import AdminField from '@/components/admin/AdminField.vue';
import ColleaguePicker from '@/components/admin/ColleaguePicker.vue';
import { siteButtonVariants } from '@/components/site/siteButtonVariants';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import RequestList from '@/components/staff/RequestList.vue';
import { usePermissions } from '@/composables/usePermissions';
import { exportMethod } from '@/routes/admin/requests';
import { index } from '@/routes/reviews';
import type { Colleague, LeaveRequest, Option } from '@/types';

const props = defineProps<{
    withMe: LeaveRequest[];
    canActOn: LeaveRequest[];
    awaitingMyResponse: LeaveRequest[];
    recentlyHandled: LeaveRequest[];
    /** Every request within reach, for officers who review all requests. */
    allRequests: LeaveRequest[] | null;
    filters: { category: string; status: string; staff: number | null };
    staffOptions: Colleague[];
    departments: { id: number; name: string }[];
    categories: Option[];
    statuses: Option[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Requests to review', href: index() }],
    },
});

const { can } = usePermissions();

const filters = reactive({ ...props.filters });

const applyFilters = (): void => {
    router.get(
        index.url(),
        {
            category: filters.category || undefined,
            status: filters.status || undefined,
            staff: filters.staff ?? undefined,
        },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['allRequests', 'filters'],
        },
    );
};

const report = reactive({
    staff_ids: [] as number[],
    department_id: '' as number | '',
    category: '',
    status: '',
    from: '',
    to: '',
});

const staffToAdd = ref<number | null>(null);

const reportStaff = computed(() =>
    report.staff_ids
        .map((id) => props.staffOptions.find((member) => member.id === id))
        .filter((member): member is Colleague => !!member),
);

const addReportStaff = (id: number | null): void => {
    if (id !== null && !report.staff_ids.includes(id)) {
        report.staff_ids = [...report.staff_ids, id];
    }

    staffToAdd.value = null;
};

const reportUrl = (format: 'pdf' | 'csv'): string =>
    exportMethod.url(format, {
        query: {
            staff_ids: report.staff_ids.length ? report.staff_ids : undefined,
            department_id: report.department_id || undefined,
            category: report.category || undefined,
            status: report.status || undefined,
            from: report.from || undefined,
            to: report.to || undefined,
        },
    });
</script>

<template>
    <Head title="Requests to review" />

    <div>
        <PortalPageHeader title="Requests to review">
            <p>
                Leave, absence and permission requests sent to you, and those
                you may approve or recommend.
            </p>
        </PortalPageHeader>

        <div class="portal-container space-y-10 py-8 sm:py-10">
            <section class="space-y-3">
                <h2 class="font-heading text-2xl font-bold">
                    With you
                    <span class="text-muted-foreground"
                        >({{ withMe.length }})</span
                    >
                </h2>
                <RequestList
                    :leave-requests="withMe"
                    empty="No requests are waiting for you."
                />
            </section>

            <section v-if="awaitingMyResponse.length" class="space-y-3">
                <h2 class="font-heading text-2xl font-bold">
                    Waiting for your response
                </h2>
                <RequestList
                    :leave-requests="awaitingMyResponse"
                    empty="Nothing is waiting for your response."
                />
            </section>

            <section v-if="canActOn.length" class="space-y-3">
                <h2 class="font-heading text-2xl font-bold">
                    Others you can act on
                </h2>
                <p class="text-muted-foreground">
                    Requests with another officer, or not yet with anyone, that
                    you are permitted to decide or recommend.
                </p>
                <RequestList :leave-requests="canActOn" empty="" />
            </section>

            <section v-if="allRequests" class="space-y-4">
                <h2 class="font-heading text-2xl font-bold">All requests</h2>
                <form
                    class="grid gap-4 sm:grid-cols-[1fr_1fr_2fr_auto] sm:items-end"
                    @submit.prevent="applyFilters"
                >
                    <AdminField id="filter-category" label="Kind">
                        <select
                            id="filter-category"
                            v-model="filters.category"
                            class="portal-input"
                        >
                            <option value="">All</option>
                            <option
                                v-for="category in categories"
                                :key="category.value"
                                :value="category.value"
                            >
                                {{ category.label }}
                            </option>
                        </select>
                    </AdminField>
                    <AdminField id="filter-status" label="Status">
                        <select
                            id="filter-status"
                            v-model="filters.status"
                            class="portal-input"
                        >
                            <option value="">All</option>
                            <option
                                v-for="status in statuses"
                                :key="status.value"
                                :value="status.value"
                            >
                                {{ status.label }}
                            </option>
                        </select>
                    </AdminField>
                    <AdminField id="filter-staff" label="Staff member">
                        <ColleaguePicker
                            id="filter-staff"
                            v-model="filters.staff"
                            :colleagues="staffOptions"
                        />
                    </AdminField>
                    <SiteButton type="submit" size="sm">Show</SiteButton>
                </form>
                <RequestList
                    :leave-requests="allRequests"
                    empty="No requests match."
                />
                <p
                    v-if="allRequests.length === 100"
                    class="text-[0.95rem] text-muted-foreground"
                >
                    Showing the latest 100. Narrow the filters, or download a
                    report, to see more.
                </p>
            </section>

            <section v-if="recentlyHandled.length" class="space-y-3">
                <h2 class="font-heading text-2xl font-bold">
                    Recently handled by you
                </h2>
                <RequestList :leave-requests="recentlyHandled" empty="" />
            </section>

            <PortalPanel
                v-if="can('reports.download')"
                title="Download request history"
                :icon="FileSpreadsheet"
            >
                <template #description>
                    For one staff member, several, a department or everyone you
                    oversee. Leave every field empty to include all.
                </template>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="space-y-3 sm:col-span-2">
                        <AdminField id="report-staff" label="Staff members">
                            <ColleaguePicker
                                id="report-staff"
                                :model-value="staffToAdd"
                                :colleagues="staffOptions"
                                :exclude="report.staff_ids"
                                @update:model-value="addReportStaff"
                            />
                        </AdminField>
                        <ul
                            v-if="reportStaff.length"
                            class="flex flex-wrap gap-2"
                        >
                            <li
                                v-for="member in reportStaff"
                                :key="member.id"
                                class="inline-flex items-center gap-1 rounded-full bg-secondary px-3 py-1 text-[0.95rem]"
                            >
                                {{ member.name }}
                                <button
                                    type="button"
                                    class="rounded-full p-0.5 hover:bg-background"
                                    :aria-label="`Remove ${member.name}`"
                                    @click="
                                        report.staff_ids =
                                            report.staff_ids.filter(
                                                (id) => id !== member.id,
                                            )
                                    "
                                >
                                    <X class="size-3.5" />
                                </button>
                            </li>
                        </ul>
                    </div>
                    <AdminField
                        v-if="departments.length"
                        id="report-department"
                        label="Department or unit"
                    >
                        <select
                            id="report-department"
                            v-model="report.department_id"
                            class="portal-input"
                        >
                            <option value="">All</option>
                            <option
                                v-for="department in departments"
                                :key="department.id"
                                :value="department.id"
                            >
                                {{ department.name }}
                            </option>
                        </select>
                    </AdminField>
                    <AdminField id="report-category" label="Kind">
                        <select
                            id="report-category"
                            v-model="report.category"
                            class="portal-input"
                        >
                            <option value="">All</option>
                            <option
                                v-for="category in categories"
                                :key="category.value"
                                :value="category.value"
                            >
                                {{ category.label }}
                            </option>
                        </select>
                    </AdminField>
                    <AdminField id="report-status" label="Status">
                        <select
                            id="report-status"
                            v-model="report.status"
                            class="portal-input"
                        >
                            <option value="">All</option>
                            <option
                                v-for="status in statuses"
                                :key="status.value"
                                :value="status.value"
                            >
                                {{ status.label }}
                            </option>
                        </select>
                    </AdminField>
                    <div class="grid grid-cols-2 gap-3">
                        <AdminField id="report-from" label="From">
                            <input
                                id="report-from"
                                v-model="report.from"
                                type="date"
                                class="portal-input"
                            />
                        </AdminField>
                        <AdminField id="report-to" label="To">
                            <input
                                id="report-to"
                                v-model="report.to"
                                type="date"
                                :min="report.from || undefined"
                                class="portal-input"
                            />
                        </AdminField>
                    </div>
                    <div class="flex flex-wrap gap-2 sm:col-span-2">
                        <a
                            :href="reportUrl('pdf')"
                            :class="
                                siteButtonVariants({
                                    variant: 'outline',
                                    size: 'sm',
                                })
                            "
                        >
                            <Download />
                            PDF
                        </a>
                        <a
                            :href="reportUrl('csv')"
                            :class="
                                siteButtonVariants({
                                    variant: 'outline',
                                    size: 'sm',
                                })
                            "
                        >
                            <Download />
                            Excel / CSV
                        </a>
                    </div>
                </div>
            </PortalPanel>
        </div>
    </div>
</template>
