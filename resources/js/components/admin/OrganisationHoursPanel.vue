<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Clock } from '@lucide/vue';
import AdminField from '@/components/admin/AdminField.vue';
import InputError from '@/components/InputError.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import { destroy, store } from '@/routes/admin/organisation-hours';
import type { OrganisationHours, OrganisationHoursSettings } from '@/types';

const props = defineProps<{ hours: OrganisationHoursSettings }>();

const dayNames = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

const form = useForm({
    from: props.hours.today,
    days: [...props.hours.current.days],
    start: props.hours.current.start,
    end: props.hours.current.end,
    grace_minutes: props.hours.current.grace_minutes,
});

const describe = (hours: OrganisationHours): string =>
    `${hours.days.map((day) => dayNames[day - 1]).join(', ')}, ${hours.start} to ${hours.end}, ${hours.grace_minutes} minutes' grace`;

const save = (): void => {
    form.post(store.url(), { preserveScroll: true });
};

const remove = (from: string): void => {
    if (window.confirm('Remove this change to the standard hours?')) {
        router.delete(destroy.url(from), { preserveScroll: true });
    }
};
</script>

<!-- The hours for everyone without their own, changed from a day onwards. -->
<template>
    <PortalPanel title="Standard working hours" :icon="Clock">
        <template #description>
            For everyone without their own hours on the Staff accounts page.
            Lateness and absence are worked out from them. Now:
            {{ describe(hours.current) }}.
        </template>
        <form class="grid max-w-2xl gap-6" @submit.prevent="save">
            <fieldset>
                <legend class="portal-label-text">Working days</legend>
                <div class="mt-2 flex flex-wrap gap-x-5 gap-y-2">
                    <label
                        v-for="(name, dayIndex) in dayNames"
                        :key="name"
                        class="flex items-center gap-2"
                    >
                        <input
                            v-model="form.days"
                            type="checkbox"
                            :value="dayIndex + 1"
                        />
                        {{ name }}
                    </label>
                </div>
                <InputError :message="form.errors.days" class="mt-1.5" />
            </fieldset>
            <div class="grid gap-4 sm:grid-cols-3">
                <AdminField
                    id="hours-start"
                    label="Start"
                    :error="form.errors.start"
                >
                    <input
                        id="hours-start"
                        v-model="form.start"
                        type="time"
                        required
                        class="portal-input"
                    />
                </AdminField>
                <AdminField
                    id="hours-end"
                    label="Close"
                    :error="form.errors.end"
                >
                    <input
                        id="hours-end"
                        v-model="form.end"
                        type="time"
                        required
                        class="portal-input"
                    />
                </AdminField>
                <AdminField
                    id="hours-grace"
                    label="Grace, in minutes"
                    :error="form.errors.grace_minutes"
                >
                    <input
                        id="hours-grace"
                        v-model.number="form.grace_minutes"
                        type="number"
                        min="0"
                        max="120"
                        required
                        class="portal-input tabular-nums"
                    />
                </AdminField>
            </div>
            <AdminField
                id="hours-from"
                label="Apply from"
                hint="Earlier days keep the hours they had, so past attendance and payslips do not change."
                :error="form.errors.from"
            >
                <input
                    id="hours-from"
                    v-model="form.from"
                    type="date"
                    required
                    :min="hours.earliest"
                    class="portal-input sm:w-52"
                />
            </AdminField>
            <div>
                <SiteButton type="submit" :disabled="form.processing">
                    Save working hours
                </SiteButton>
            </div>
        </form>

        <ul
            v-if="hours.changes.length"
            class="mt-6 divide-y divide-border border-y border-border"
        >
            <li
                v-for="change in hours.changes"
                :key="change.from"
                class="flex flex-wrap items-center gap-x-4 py-2.5"
            >
                <span class="font-semibold">From {{ change.label }}</span>
                <span>{{ describe(change) }}</span>
                <button
                    v-if="change.canRemove"
                    type="button"
                    class="ml-auto font-semibold text-destructive hover:underline"
                    @click="remove(change.from)"
                >
                    Remove
                </button>
            </li>
        </ul>
    </PortalPanel>
</template>
