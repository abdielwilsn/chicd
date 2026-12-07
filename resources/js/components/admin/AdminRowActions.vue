<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Eye, EyeOff, Pencil, Trash2 } from '@lucide/vue';
import { usePermissions } from '@/composables/usePermissions';
import { publication } from '@/routes/admin/content';

type Props = {
    editHref: string;
    destroyUrl: string;
    /** The question asked before removing, e.g. 'Remove "Title"?' */
    confirmMessage: string;
    /** For website content: its kind, as in its admin URL, e.g. "news". */
    contentType?: string;
    contentId?: number;
    isPublished?: boolean;
};

const props = defineProps<Props>();

const { can } = usePermissions();

function remove(): void {
    if (!window.confirm(props.confirmMessage)) {
        return;
    }

    router.delete(props.destroyUrl, { preserveScroll: true });
}

function togglePublished(): void {
    if (!props.contentType || props.contentId === undefined) {
        return;
    }

    router.put(
        publication.url({
            contentType: props.contentType,
            id: props.contentId,
        }),
        { is_published: !props.isPublished },
        { preserveScroll: true },
    );
}
</script>

<!--
    Edit and remove actions for a row in an admin list, and for website
    content, publish or unpublish without opening it.
-->
<template>
    <div class="flex flex-wrap justify-end gap-x-4 gap-y-2">
        <button
            v-if="contentType && can('website.publish')"
            type="button"
            class="inline-flex items-center gap-1.5 font-semibold text-brand-700 hover:underline dark:text-brand-200"
            @click="togglePublished"
        >
            <template v-if="isPublished">
                <EyeOff class="size-4" />
                Unpublish
            </template>
            <template v-else>
                <Eye class="size-4" />
                Publish
            </template>
        </button>
        <Link
            :href="editHref"
            class="inline-flex items-center gap-1.5 font-semibold text-brand-700 hover:underline dark:text-brand-200"
        >
            <Pencil class="size-4" />
            Edit
        </Link>
        <button
            type="button"
            class="inline-flex items-center gap-1.5 font-semibold text-destructive hover:underline"
            @click="remove"
        >
            <Trash2 class="size-4" />
            Remove
        </button>
    </div>
</template>
