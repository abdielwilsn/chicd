<script setup lang="ts">
import { usePermissions } from '@/composables/usePermissions';

type Props = {
    /** What "published" means for this kind of content. */
    description?: string;
};

withDefaults(defineProps<Props>(), {
    description:
        'Untick to unpublish: it is hidden from visitors but kept here, and can be published again at any time.',
});

const published = defineModel<boolean>({ required: true });

const { can } = usePermissions();
</script>

<!--
    The "show on the website" checkbox for admin content. Editors without the
    publish permission see it locked: what they save stays as it is.
-->
<template>
    <fieldset class="space-y-3">
        <legend class="portal-label-text">On the website</legend>
        <label class="flex items-start gap-3">
            <input
                v-model="published"
                type="checkbox"
                class="mt-1"
                :disabled="!can('website.publish')"
            />
            <span>
                <span class="font-semibold">Published</span>
                <span
                    v-if="can('website.publish')"
                    class="block text-[0.95rem] text-muted-foreground"
                    >{{ description }}</span
                >
                <span v-else class="block text-[0.95rem] text-muted-foreground"
                    >You can save drafts. An administrator who can publish puts
                    them on the website.</span
                >
            </span>
        </label>
        <slot />
    </fieldset>
</template>
