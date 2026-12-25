<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Coins, Plus, Trash2 } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import { update } from '@/routes/admin/donation-settings';

const props = defineProps<{ amounts: number[] }>();

const form = useForm({
    suggested: [...props.amounts] as (number | '')[],
});

const errorFor = (position: number): string | undefined =>
    (form.errors as Record<string, string | undefined>)[
        `suggested.${position}`
    ];

const save = (): void => {
    form.put(update.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.suggested = [...props.amounts];
            form.defaults();
        },
    });
};
</script>

<!-- The amounts offered as buttons on the Donate page. -->
<template>
    <PortalPanel title="Suggested amounts" :icon="Coins">
        <template #description>
            The amounts offered on the Donate page, in naira. Donors can always
            type their own. The second smallest is chosen to begin with.
        </template>
        <form @submit.prevent="save">
            <ul class="flex flex-wrap gap-4">
                <li
                    v-for="(_, position) in form.suggested"
                    :key="position"
                    class="w-44"
                >
                    <div class="flex items-center gap-1">
                        <input
                            v-model.number="form.suggested[position]"
                            type="number"
                            min="100"
                            step="1"
                            required
                            :aria-label="`Amount ${position + 1}`"
                            class="portal-input tabular-nums"
                        />
                        <button
                            v-if="form.suggested.length > 2"
                            type="button"
                            class="p-2 text-destructive"
                            @click="form.suggested.splice(position, 1)"
                        >
                            <Trash2 class="size-4" />
                            <span class="sr-only"
                                >Remove amount {{ position + 1 }}</span
                            >
                        </button>
                    </div>
                    <InputError :message="errorFor(position)" class="mt-1.5" />
                </li>
            </ul>
            <InputError :message="form.errors.suggested" class="mt-1.5" />
            <div class="mt-5 flex flex-wrap gap-3">
                <SiteButton type="submit" :disabled="form.processing">
                    Save amounts
                </SiteButton>
                <SiteButton
                    v-if="form.suggested.length < 6"
                    type="button"
                    variant="outline"
                    @click="form.suggested.push('')"
                >
                    <Plus /> Add an amount
                </SiteButton>
            </div>
        </form>
    </PortalPanel>
</template>
