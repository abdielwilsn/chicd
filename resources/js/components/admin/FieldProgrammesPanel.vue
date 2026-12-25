<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ClipboardList } from '@lucide/vue';
import { computed } from 'vue';
import AdminField from '@/components/admin/AdminField.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import { update } from '@/routes/admin/field-programmes';

const props = defineProps<{ programmes: string[] }>();

const form = useForm({ list: props.programmes.join('\n') });

const error = computed(() => Object.values(form.errors)[0]);

const save = (): void => {
    form.transform(({ list }) => ({
        programmes: list
            .split('\n')
            .map((name) => name.trim())
            .filter((name) => name !== ''),
    })).put(update.url(), { preserveScroll: true });
};
</script>

<!-- What staff choose from when they record a field activity. -->
<template>
    <PortalPanel title="Field activity programmes" :icon="ClipboardList">
        <form class="grid max-w-2xl gap-6" @submit.prevent="save">
            <AdminField
                id="field-programmes"
                label="Programmes staff choose from"
                hint="One per line. Activities already recorded keep the name they were recorded with."
                :error="error"
            >
                <textarea
                    id="field-programmes"
                    v-model="form.list"
                    required
                    rows="6"
                    class="portal-input resize-y"
                />
            </AdminField>
            <div>
                <SiteButton type="submit" :disabled="form.processing">
                    Save programmes
                </SiteButton>
            </div>
        </form>
    </PortalPanel>
</template>
