<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Crosshair, MapPin, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import AdminField from '@/components/admin/AdminField.vue';
import ColleaguePicker from '@/components/admin/ColleaguePicker.vue';
import InputError from '@/components/InputError.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import { Spinner } from '@/components/ui/spinner';
import { useDeviceLocation } from '@/composables/useDeviceLocation';
import { destroy, store, update } from '@/routes/admin/work-locations';
import type { Colleague, WorkLocation } from '@/types';

const props = defineProps<{
    locations: WorkLocation[];
    colleagues: Colleague[];
}>();

const form = useForm({
    name: '',
    address: '',
    latitude: '' as string | number,
    longitude: '' as string | number,
    geofence_radius_metres: 100,
    is_for_everyone: true,
    staff_ids: [] as number[],
});

const editing = ref<WorkLocation | null>(null);
const staffToAdd = ref<number | null>(null);

const { locating, locationError, readLocation } = useDeviceLocation();

const useCurrentLocation = async (): Promise<void> => {
    const location = await readLocation();

    if (location) {
        form.latitude = Number(location.latitude.toFixed(7));
        form.longitude = Number(location.longitude.toFixed(7));
    }
};

const assignedStaff = computed(() =>
    form.staff_ids
        .map((id) => props.colleagues.find((colleague) => colleague.id === id))
        .filter((colleague): colleague is Colleague => !!colleague),
);

const addStaff = (id: number | null): void => {
    if (id !== null && !form.staff_ids.includes(id)) {
        form.staff_ids = [...form.staff_ids, id];
    }

    staffToAdd.value = null;
};

const removeStaff = (id: number): void => {
    form.staff_ids = form.staff_ids.filter((staffId) => staffId !== id);
};

const edit = (location: WorkLocation): void => {
    editing.value = location;
    form.clearErrors();
    form.name = location.name;
    form.address = location.address ?? '';
    form.latitude = location.latitude;
    form.longitude = location.longitude;
    form.geofence_radius_metres = location.geofence_radius_metres;
    form.is_for_everyone = location.is_for_everyone;
    form.staff_ids = location.staff.map((member) => member.id);
};

const stopEditing = (): void => {
    editing.value = null;
    form.reset();
    form.clearErrors();
};

const save = (): void => {
    const options = { preserveScroll: true, onSuccess: stopEditing };

    if (editing.value) {
        form.put(update.url(editing.value.id), options);
    } else {
        form.post(store.url(), options);
    }
};

const remove = (location: WorkLocation): void => {
    if (!window.confirm(`Remove ${location.name}?`)) {
        return;
    }

    router.delete(destroy.url(location.id), { preserveScroll: true });
};

const mapUrl = (location: WorkLocation): string =>
    `https://www.google.com/maps?q=${location.latitude},${location.longitude}`;
</script>

<template>
    <PortalPanel title="Approved work locations" :icon="MapPin">
        <template #description>
            Office clock-ins are checked against the nearest location the staff
            member may work at. A clock-in outside the circle is recorded and
            flagged for review on their timesheet. Offices are for everyone;
            field sites and other places of official duty can be approved for
            selected staff only.
        </template>

        <form class="grid gap-5 sm:grid-cols-2" @submit.prevent="save">
            <AdminField
                id="location-name"
                label="Name"
                :error="form.errors.name"
            >
                <input
                    id="location-name"
                    v-model="form.name"
                    type="text"
                    required
                    placeholder="For example, Uyo office"
                    class="portal-input"
                />
            </AdminField>
            <AdminField
                id="location-address"
                label="Address"
                note="(optional)"
                :error="form.errors.address"
            >
                <input
                    id="location-address"
                    v-model="form.address"
                    type="text"
                    class="portal-input"
                />
            </AdminField>
            <AdminField
                id="location-latitude"
                label="Latitude"
                :error="form.errors.latitude"
            >
                <input
                    id="location-latitude"
                    v-model="form.latitude"
                    type="number"
                    step="0.0000001"
                    required
                    class="portal-input tabular-nums"
                />
            </AdminField>
            <AdminField
                id="location-longitude"
                label="Longitude"
                :error="form.errors.longitude"
            >
                <input
                    id="location-longitude"
                    v-model="form.longitude"
                    type="number"
                    step="0.0000001"
                    required
                    class="portal-input tabular-nums"
                />
            </AdminField>
            <div class="sm:col-span-2">
                <SiteButton
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="locating"
                    @click="useCurrentLocation"
                >
                    <Spinner v-if="locating" />
                    <Crosshair v-else />
                    Use my current location
                </SiteButton>
                <p class="mt-1 text-[0.9rem] text-muted-foreground">
                    Stand at the location and press this, or copy the
                    coordinates from a map.
                </p>
                <InputError :message="locationError ?? undefined" />
            </div>
            <AdminField
                id="location-radius"
                label="Accepted radius (metres)"
                hint="How far from the point a clock-in still counts as at the location."
                :error="form.errors.geofence_radius_metres"
            >
                <input
                    id="location-radius"
                    v-model="form.geofence_radius_metres"
                    type="number"
                    min="20"
                    max="5000"
                    required
                    class="portal-input tabular-nums"
                />
            </AdminField>
            <fieldset class="space-y-2">
                <legend class="portal-label-text">Who may work here</legend>
                <label class="flex items-center gap-2">
                    <input
                        v-model="form.is_for_everyone"
                        type="radio"
                        :value="true"
                    />
                    Everyone (an office)
                </label>
                <label class="flex items-center gap-2">
                    <input
                        v-model="form.is_for_everyone"
                        type="radio"
                        :value="false"
                    />
                    Selected staff only
                </label>
            </fieldset>
            <div v-if="!form.is_for_everyone" class="space-y-3 sm:col-span-2">
                <AdminField
                    id="location-staff"
                    label="Staff approved to work here"
                    :error="form.errors.staff_ids"
                >
                    <ColleaguePicker
                        id="location-staff"
                        :model-value="staffToAdd"
                        :colleagues="colleagues"
                        :exclude="form.staff_ids"
                        @update:model-value="addStaff"
                    />
                </AdminField>
                <ul v-if="assignedStaff.length" class="flex flex-wrap gap-2">
                    <li
                        v-for="member in assignedStaff"
                        :key="member.id"
                        class="inline-flex items-center gap-1 rounded-full bg-secondary px-3 py-1 text-[0.95rem]"
                    >
                        {{ member.name }}
                        <button
                            type="button"
                            class="rounded-full p-0.5 hover:bg-background"
                            :aria-label="`Remove ${member.name}`"
                            @click="removeStaff(member.id)"
                        >
                            <X class="size-3.5" />
                        </button>
                    </li>
                </ul>
                <p v-else class="text-[0.95rem] text-muted-foreground">
                    No one yet. With no one selected, the location is not used.
                </p>
            </div>
            <div class="flex gap-2 sm:col-span-2">
                <SiteButton type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    {{ editing ? 'Save location' : 'Add location' }}
                </SiteButton>
                <SiteButton
                    v-if="editing"
                    type="button"
                    variant="outline"
                    @click="stopEditing"
                >
                    Cancel
                </SiteButton>
            </div>
        </form>

        <ul
            v-if="locations.length"
            class="mt-8 divide-y divide-border border-y border-border"
        >
            <li
                v-for="location in locations"
                :key="location.id"
                class="flex flex-wrap items-start gap-x-4 gap-y-1 py-3"
            >
                <div class="min-w-0">
                    <span class="font-semibold">{{ location.name }}</span>
                    <span
                        class="block text-[0.95rem] text-muted-foreground tabular-nums"
                    >
                        {{ location.latitude }}, {{ location.longitude }} ·
                        {{ location.geofence_radius_metres }} m radius ·
                        <a
                            :href="mapUrl(location)"
                            target="_blank"
                            rel="noopener"
                            class="underline"
                            >view on a map</a
                        >
                    </span>
                    <span class="block text-[0.95rem]">
                        <template v-if="location.is_for_everyone"
                            >For everyone</template
                        >
                        <template v-else-if="location.staff.length"
                            >For
                            {{
                                location.staff
                                    .map((member) => member.name)
                                    .join(', ')
                            }}</template
                        >
                        <template v-else
                            >Not in use (no staff selected)</template
                        >
                    </span>
                </div>
                <span class="ml-auto flex gap-4">
                    <button
                        type="button"
                        class="font-semibold text-brand-700 hover:underline dark:text-brand-200"
                        @click="edit(location)"
                    >
                        Edit
                    </button>
                    <button
                        v-if="location.attendances_count === 0"
                        type="button"
                        class="font-semibold text-destructive hover:underline"
                        @click="remove(location)"
                    >
                        Remove
                    </button>
                </span>
            </li>
        </ul>
        <p v-else class="mt-8 text-muted-foreground">
            No locations yet. Until one is added, every clock-in is flagged.
        </p>
    </PortalPanel>
</template>
