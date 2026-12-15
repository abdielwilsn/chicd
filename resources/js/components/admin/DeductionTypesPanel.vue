<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Plus, ReceiptText, Trash2 } from '@lucide/vue';
import { reactive, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import { destroy, store, update } from '@/routes/admin/deduction-types';
import type { DeductionType } from '@/types';

const props = defineProps<{
    types: DeductionType[];
}>();

const form = useForm({ name: '' });

/** The name being typed for each added deduction, keyed by id. */
const names = reactive<Record<number, string>>({});

watch(
    () => props.types,
    (types) => {
        for (const type of types) {
            names[type.id] = type.name;
        }
    },
    { immediate: true },
);

const add = (): void => {
    form.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const rename = (type: DeductionType): void => {
    router.patch(
        update.url(type.id),
        { name: names[type.id] },
        { preserveScroll: true },
    );
};

const remove = (type: DeductionType): void => {
    if (
        !window.confirm(
            `Remove ${type.name}? It stops applying to everyone from the next pay approved. Payslips already approved still show it.`,
        )
    ) {
        return;
    }

    router.delete(destroy.url(type.id), { preserveScroll: true });
};
</script>

<template>
    <PortalPanel title="Deduction types" :icon="ReceiptText">
        <p class="text-[0.95rem] text-muted-foreground">
            PAYE, pension, NHF and health insurance apply to everyone and must
            be set up, or marked Not applicable, for each staff member. Add
            other deductions here, then set them up for the staff they apply to
            on the Staff accounts page.
        </p>

        <ul class="mt-4 divide-y divide-border border-y border-border">
            <li
                v-for="type in types"
                :key="type.id"
                class="flex flex-wrap items-center gap-3 py-2.5"
            >
                <template v-if="type.is_statutory">
                    <span class="font-semibold">{{ type.name }}</span>
                    <span class="text-[0.9rem] text-muted-foreground"
                        >Statutory</span
                    >
                </template>
                <form
                    v-else
                    class="flex flex-1 flex-wrap items-center gap-2"
                    @submit.prevent="rename(type)"
                >
                    <label :for="`deduction-type-${type.id}`" class="sr-only"
                        >Name of {{ type.name }}</label
                    >
                    <input
                        :id="`deduction-type-${type.id}`"
                        v-model="names[type.id]"
                        type="text"
                        maxlength="80"
                        required
                        class="portal-input max-w-xs py-2"
                    />
                    <SiteButton
                        v-if="names[type.id] !== type.name"
                        type="submit"
                        size="sm"
                        variant="outline"
                    >
                        Rename
                    </SiteButton>
                    <button
                        type="button"
                        class="ml-auto inline-flex items-center gap-1.5 text-[0.9rem] font-semibold text-destructive hover:underline"
                        @click="remove(type)"
                    >
                        <Trash2 class="size-4" />
                        Remove
                    </button>
                </form>
            </li>
        </ul>
        <InputError class="mt-2" :message="$page.props.errors.deduction" />

        <form class="mt-4 flex flex-wrap items-end gap-2" @submit.prevent="add">
            <div class="min-w-56 flex-1 sm:max-w-sm">
                <label for="new-deduction-type" class="portal-label-text"
                    >Add a deduction</label
                >
                <input
                    id="new-deduction-type"
                    v-model="form.name"
                    type="text"
                    maxlength="80"
                    required
                    placeholder="For example, Staff loan repayment"
                    class="portal-input mt-1"
                />
            </div>
            <SiteButton type="submit" :disabled="form.processing">
                <Plus />
                Add
            </SiteButton>
            <InputError class="w-full" :message="form.errors.name" />
        </form>
    </PortalPanel>
</template>
