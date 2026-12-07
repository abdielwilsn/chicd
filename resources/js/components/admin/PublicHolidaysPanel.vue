<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { CalendarOff } from '@lucide/vue';
import AdminField from '@/components/admin/AdminField.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import {
    destroy as destroyHoliday,
    store as storeHoliday,
} from '@/routes/admin/holidays';
import type { PublicHoliday } from '@/types';

defineProps<{
    holidays: PublicHoliday[];
}>();

const holidayForm = useForm({ date: '', name: '' });

const addHoliday = (): void => {
    holidayForm.post(storeHoliday.url(), {
        preserveScroll: true,
        onSuccess: () => holidayForm.reset(),
    });
};

const removeHoliday = (holiday: PublicHoliday): void => {
    if (!window.confirm(`Remove ${holiday.name}?`)) {
        return;
    }

    router.delete(destroyHoliday.url(holiday.id), { preserveScroll: true });
};
</script>

<!-- Public holidays, which are not working days for anyone. -->
<template>
    <PortalPanel title="Public holidays" :icon="CalendarOff">
        <form
            class="grid gap-4 sm:grid-cols-[12rem_1fr_auto] sm:items-end"
            @submit.prevent="addHoliday"
        >
            <AdminField
                id="holiday-date"
                label="Date"
                :error="holidayForm.errors.date"
            >
                <input
                    id="holiday-date"
                    v-model="holidayForm.date"
                    type="date"
                    required
                    class="portal-input"
                />
            </AdminField>
            <AdminField
                id="holiday-name"
                label="Name"
                :error="holidayForm.errors.name"
            >
                <input
                    id="holiday-name"
                    v-model="holidayForm.name"
                    type="text"
                    required
                    placeholder="For example, Independence Day"
                    class="portal-input"
                />
            </AdminField>
            <SiteButton type="submit" :disabled="holidayForm.processing">
                Add holiday
            </SiteButton>
        </form>

        <ul
            v-if="holidays.length"
            class="mt-6 divide-y divide-border border-y border-border"
        >
            <li
                v-for="holiday in holidays"
                :key="holiday.id"
                class="flex items-center gap-4 py-2.5"
            >
                <span class="w-36 tabular-nums">{{ holiday.label }}</span>
                <span class="font-semibold">{{ holiday.name }}</span>
                <button
                    type="button"
                    class="ml-auto font-semibold text-destructive hover:underline"
                    @click="removeHoliday(holiday)"
                >
                    Remove
                </button>
            </li>
        </ul>
        <p v-else class="mt-6 text-muted-foreground">
            No public holidays added yet.
        </p>
    </PortalPanel>
</template>
