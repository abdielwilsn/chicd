<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Network } from '@lucide/vue';
import { ref } from 'vue';
import AdminField from '@/components/admin/AdminField.vue';
import ColleaguePicker from '@/components/admin/ColleaguePicker.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import { destroy, store, update } from '@/routes/admin/departments';
import type { Colleague, Department } from '@/types';

defineProps<{
    departments: Department[];
    colleagues: Colleague[];
}>();

const form = useForm({
    name: '',
    head_id: null as number | null,
});

/** The unit being edited, or null when adding one. */
const editing = ref<Department | null>(null);

const edit = (department: Department): void => {
    editing.value = department;
    form.clearErrors();
    form.name = department.name;
    form.head_id = department.head_id;
};

const stopEditing = (): void => {
    editing.value = null;
    form.reset();
    form.clearErrors();
};

const save = (): void => {
    const options = { preserveScroll: true, onSuccess: stopEditing };

    if (editing.value) {
        form.patch(update.url(editing.value.id), options);
    } else {
        form.post(store.url(), options);
    }
};

const remove = (department: Department): void => {
    if (
        !window.confirm(
            `Remove ${department.name}? Its ${department.members_count} staff will no longer belong to a unit.`,
        )
    ) {
        return;
    }

    router.delete(destroy.url(department.id), { preserveScroll: true });
};
</script>

<template>
    <PortalPanel title="Departments and units" :icon="Network">
        <template #description>
            Unit heads with restricted access see only the staff in their units
            and the staff who report to them.
        </template>

        <form
            class="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
            @submit.prevent="save"
        >
            <AdminField
                id="department-name"
                label="Name"
                :error="form.errors.name"
            >
                <input
                    id="department-name"
                    v-model="form.name"
                    type="text"
                    required
                    placeholder="For example, Programmes"
                    class="portal-input"
                />
            </AdminField>
            <AdminField
                id="department-head"
                label="Head of unit"
                note="(optional)"
                :error="form.errors.head_id"
            >
                <ColleaguePicker
                    id="department-head"
                    v-model="form.head_id"
                    :colleagues="colleagues"
                />
            </AdminField>
            <div class="flex gap-2">
                <SiteButton type="submit" :disabled="form.processing">
                    {{ editing ? 'Save unit' : 'Add unit' }}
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
            v-if="departments.length"
            class="mt-6 divide-y divide-border border-y border-border"
        >
            <li
                v-for="department in departments"
                :key="department.id"
                class="flex flex-wrap items-center gap-x-4 gap-y-1 py-2.5"
            >
                <span class="font-semibold">{{ department.name }}</span>
                <span class="text-[0.95rem] text-muted-foreground">
                    {{ department.members_count }}
                    {{ department.members_count === 1 ? 'person' : 'people' }}
                    <template v-if="department.head_name">
                        · headed by {{ department.head_name }}</template
                    >
                </span>
                <span class="ml-auto flex gap-4">
                    <button
                        type="button"
                        class="font-semibold text-brand-700 hover:underline dark:text-brand-200"
                        @click="edit(department)"
                    >
                        Edit
                    </button>
                    <button
                        type="button"
                        class="font-semibold text-destructive hover:underline"
                        @click="remove(department)"
                    >
                        Remove
                    </button>
                </span>
            </li>
        </ul>
        <p v-else class="mt-6 text-muted-foreground">No units added yet.</p>
    </PortalPanel>
</template>
