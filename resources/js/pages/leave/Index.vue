<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { CalendarPlus, ChevronRight, Palmtree } from '@lucide/vue';
import { computed, watch } from 'vue';
import AdminField from '@/components/admin/AdminField.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import DownloadLinks from '@/components/staff/DownloadLinks.vue';
import PortalEmptyState from '@/components/staff/PortalEmptyState.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import StatusBadge from '@/components/staff/StatusBadge.vue';
import { Spinner } from '@/components/ui/spinner';
import { history, index, show, store } from '@/routes/leave';
import type { LeaveRequest, Option, RequestCategoryValue } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'My requests', href: index() }],
    },
});

const props = defineProps<{
    leaveRequests: LeaveRequest[];
    categories: Option[];
    types: Option[];
    today: string;
    /** Who requests go to first, if anyone. */
    firstOfficer: string | null;
}>();

const form = useForm({
    category: 'leave' as RequestCategoryValue,
    type: props.types[0]?.value ?? 'annual',
    custom_type: '',
    starts_on: props.today,
    ends_on: props.today,
    starts_at_time: '09:00',
    ends_at_time: '12:00',
    reason: '',
});

const isLeave = computed(() => form.category === 'leave');
const isPermission = computed(() => form.category === 'permission');

watch(
    () => form.category,
    () => form.clearErrors(),
);

const categoryHelp: Record<RequestCategoryValue, string> = {
    leave: 'Time off planned or taken, such as annual, sick or study leave.',
    absence:
        'A day or days you were or will be away from work that are not leave, to be excused.',
    permission:
        'Permission to be away for part of a working day, such as to arrive late or leave early.',
};

const submit = (): void => {
    form.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => form.reset('reason', 'custom_type'),
    });
};
</script>

<template>
    <Head title="My requests" />

    <div>
        <PortalPageHeader title="My requests">
            <p>
                Apply for leave, ask for an absence to be excused or for
                permission during a working day, and follow each request until
                it is decided.
            </p>
            <template #actions>
                <DownloadLinks
                    :pdf-url="history.url('pdf')"
                    :csv-url="history.url('csv')"
                    variant="outline"
                />
            </template>
        </PortalPageHeader>

        <div class="portal-container space-y-10 py-8 sm:py-10">
            <PortalPanel title="Make a request" :icon="CalendarPlus">
                <template #description>
                    <template v-if="firstOfficer"
                        >Requests go to {{ firstOfficer }} first.</template
                    >
                    <template v-else
                        >Requests go to an officer who can approve
                        them.</template
                    >
                </template>

                <form
                    class="grid gap-5 sm:grid-cols-2"
                    @submit.prevent="submit"
                >
                    <fieldset class="sm:col-span-2">
                        <legend class="portal-label-text">
                            Kind of request
                        </legend>
                        <div class="mt-1 flex flex-wrap gap-2">
                            <label
                                v-for="category in categories"
                                :key="category.value"
                                class="cursor-pointer border px-4 py-2 font-semibold"
                                :class="
                                    form.category === category.value
                                        ? 'border-brand-600 bg-brand-50 dark:bg-brand-900/40'
                                        : 'border-border'
                                "
                            >
                                <input
                                    v-model="form.category"
                                    type="radio"
                                    name="category"
                                    :value="category.value"
                                    class="sr-only"
                                />
                                {{ category.label }}
                            </label>
                        </div>
                        <p class="mt-2 text-[0.95rem] text-muted-foreground">
                            {{ categoryHelp[form.category] }}
                        </p>
                    </fieldset>

                    <template v-if="isLeave">
                        <AdminField
                            id="leave-type"
                            label="Type of leave"
                            :error="form.errors.type"
                        >
                            <select
                                id="leave-type"
                                v-model="form.type"
                                class="portal-input"
                            >
                                <option
                                    v-for="type in types"
                                    :key="type.value"
                                    :value="type.value"
                                >
                                    {{ type.label }}
                                </option>
                            </select>
                        </AdminField>
                        <AdminField
                            v-if="form.type === 'other'"
                            id="leave-custom-type"
                            label="Name of the leave"
                            hint="The kind of leave, not the reason for it."
                            :error="form.errors.custom_type"
                        >
                            <input
                                id="leave-custom-type"
                                v-model="form.custom_type"
                                type="text"
                                required
                                maxlength="120"
                                placeholder="For example, Conference attendance"
                                class="portal-input"
                                :aria-invalid="!!form.errors.custom_type"
                            />
                        </AdminField>
                        <div v-else class="hidden sm:block" />
                    </template>

                    <AdminField
                        id="leave-starts-on"
                        :label="isPermission ? 'Date' : 'First day'"
                        :error="form.errors.starts_on"
                    >
                        <input
                            id="leave-starts-on"
                            v-model="form.starts_on"
                            type="date"
                            required
                            class="portal-input"
                            :aria-invalid="!!form.errors.starts_on"
                        />
                    </AdminField>
                    <AdminField
                        v-if="!isPermission"
                        id="leave-ends-on"
                        label="Last day"
                        :error="form.errors.ends_on"
                    >
                        <input
                            id="leave-ends-on"
                            v-model="form.ends_on"
                            type="date"
                            required
                            :min="form.starts_on"
                            class="portal-input"
                            :aria-invalid="!!form.errors.ends_on"
                        />
                    </AdminField>
                    <div v-else class="grid grid-cols-2 gap-3">
                        <AdminField
                            id="permission-from"
                            label="Away from"
                            :error="form.errors.starts_at_time"
                        >
                            <input
                                id="permission-from"
                                v-model="form.starts_at_time"
                                type="time"
                                required
                                class="portal-input"
                            />
                        </AdminField>
                        <AdminField
                            id="permission-to"
                            label="Back by"
                            :error="form.errors.ends_at_time"
                        >
                            <input
                                id="permission-to"
                                v-model="form.ends_at_time"
                                type="time"
                                required
                                class="portal-input"
                            />
                        </AdminField>
                    </div>

                    <AdminField
                        id="leave-reason"
                        :label="isLeave ? 'Note for your manager' : 'Reason'"
                        :note="isLeave ? '(optional)' : undefined"
                        :error="form.errors.reason"
                        class="sm:col-span-2"
                    >
                        <textarea
                            id="leave-reason"
                            v-model="form.reason"
                            rows="3"
                            :required="!isLeave"
                            class="portal-input resize-y"
                        />
                    </AdminField>
                    <div class="sm:col-span-2">
                        <SiteButton type="submit" :disabled="form.processing">
                            <Spinner v-if="form.processing" />
                            Send request
                        </SiteButton>
                    </div>
                </form>
            </PortalPanel>

            <section class="space-y-3">
                <h2 class="font-heading text-2xl font-bold">Your requests</h2>
                <ul
                    v-if="leaveRequests.length"
                    class="divide-y divide-border border-y border-border bg-card"
                >
                    <li
                        v-for="leaveRequest in leaveRequests"
                        :key="leaveRequest.id"
                    >
                        <Link
                            :href="show(leaveRequest.id)"
                            class="flex items-center gap-4 px-4 py-4 hover:bg-secondary/60"
                        >
                            <div class="min-w-0 flex-1 space-y-1">
                                <div
                                    class="flex flex-wrap items-center gap-x-3 gap-y-1"
                                >
                                    <StatusBadge
                                        :status="leaveRequest.status"
                                        :label="leaveRequest.status_label"
                                    />
                                    <span class="font-heading font-bold">{{
                                        leaveRequest.dates
                                    }}</span>
                                    <span class="text-muted-foreground"
                                        >{{ leaveRequest.type_label }} ·
                                        {{ leaveRequest.reference }}</span
                                    >
                                </div>
                                <p
                                    v-if="leaveRequest.awaiting_my_response"
                                    class="font-semibold text-sun-700 dark:text-sun-300"
                                >
                                    Your response is needed.
                                </p>
                                <p
                                    v-else-if="
                                        leaveRequest.status === 'pending' &&
                                        leaveRequest.current_officer
                                    "
                                    class="text-[0.95rem] text-muted-foreground"
                                >
                                    With {{ leaveRequest.current_officer }}
                                </p>
                                <p
                                    v-else-if="leaveRequest.decided_by"
                                    class="text-[0.95rem] text-muted-foreground"
                                >
                                    {{ leaveRequest.status_label }} by
                                    {{ leaveRequest.decided_by }}
                                </p>
                            </div>
                            <ChevronRight
                                class="size-5 shrink-0 text-muted-foreground"
                            />
                        </Link>
                    </li>
                </ul>
                <PortalEmptyState
                    v-else
                    :icon="Palmtree"
                    title="No requests yet"
                >
                    Requests you send appear here with their status.
                </PortalEmptyState>
            </section>
        </div>
    </div>
</template>
