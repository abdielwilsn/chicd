<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    Images,
    ImagePlus,
    Star,
    Video,
} from '@lucide/vue';
import { computed } from 'vue';
import AdminRowActions from '@/components/admin/AdminRowActions.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalEmptyState from '@/components/staff/PortalEmptyState.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import StatusBadge from '@/components/staff/StatusBadge.vue';
import { create, destroy, edit, index, order } from '@/routes/admin/gallery';
import type { AdminMediaItem, Option } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Media gallery', href: index() }],
    },
});

const props = defineProps<{
    items: AdminMediaItem[];
    /** The "Show under" choice being shown, or null for everything. */
    under: string | null;
    placements: Option[];
}>();

const underLabel = computed(
    () =>
        props.placements.find((placement) => placement.value === props.under)
            ?.label ?? null,
);

const filterBy = (event: Event): void => {
    const value = (event.target as HTMLSelectElement).value;

    router.get(index.url(), value === 'all' ? {} : { under: value }, {
        preserveScroll: true,
    });
};

const move = (item: AdminMediaItem, offset: -1 | 1): void => {
    const ids = props.items.map((each) => each.id);
    const from = ids.indexOf(item.id);
    const to = from + offset;

    if (to < 0 || to >= ids.length) {
        return;
    }

    [ids[from], ids[to]] = [ids[to], ids[from]];

    router.put(order.url(), { ids }, { preserveScroll: true });
};

const createHref = computed(() =>
    create.url(props.under ? { query: { under: props.under } } : undefined),
);
</script>

<template>
    <Head title="Media gallery" />

    <div>
        <PortalPageHeader eyebrow="Admin · Website" title="Media gallery">
            <p>
                Photographs and videos for the website. Choose where each one
                appears with "Show under": the Media Gallery, or a programme's
                page. Items marked for the hero rotate at the top of the home
                page.
            </p>
            <template #actions>
                <SiteButton :href="createHref" variant="donate">
                    <ImagePlus />
                    Add photos or a video
                </SiteButton>
            </template>
        </PortalPageHeader>

        <div class="portal-container space-y-6 py-8 sm:py-10">
            <div class="flex flex-wrap items-end gap-4">
                <label class="grid gap-1">
                    <span class="portal-label-text">Show under</span>
                    <select
                        class="portal-input min-w-72"
                        :value="under ?? 'all'"
                        @change="filterBy"
                    >
                        <option value="all">Everything</option>
                        <option
                            v-for="placement in placements"
                            :key="placement.value"
                            :value="placement.value"
                        >
                            {{ placement.label }}
                        </option>
                    </select>
                </label>
                <p class="text-[0.95rem] text-muted-foreground">
                    Use the arrows to change the order<template
                        v-if="underLabel"
                    >
                        on the {{ underLabel }} page</template
                    >.
                </p>
            </div>

            <ul
                v-if="items.length"
                class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
            >
                <li
                    v-for="(item, position) in items"
                    :key="item.id"
                    class="flex flex-col border border-border bg-card"
                >
                    <div class="relative aspect-[4/3] bg-secondary">
                        <img
                            v-if="item.type === 'photo'"
                            :src="item.url"
                            :alt="item.alt"
                            class="size-full object-cover"
                            loading="lazy"
                        />
                        <video
                            v-else
                            :src="item.url"
                            :poster="item.poster_url ?? undefined"
                            preload="metadata"
                            muted
                            class="size-full object-cover"
                        />
                        <span
                            class="absolute top-2 left-2 flex flex-wrap gap-1"
                        >
                            <span
                                v-if="item.type === 'video'"
                                class="inline-flex items-center gap-1 rounded-[3px] bg-brand-950/80 px-2 py-0.5 text-[0.8rem] font-bold text-white"
                            >
                                <Video class="size-3.5" /> Video
                            </span>
                            <span
                                v-if="item.is_cover"
                                class="rounded-[3px] bg-brand-700 px-2 py-0.5 text-[0.8rem] font-bold text-white"
                            >
                                Main photo
                            </span>
                        </span>
                        <span
                            v-if="item.show_in_hero"
                            class="absolute top-2 right-2 inline-flex items-center gap-1 rounded-[3px] bg-sun-400 px-2 py-0.5 text-[0.8rem] font-bold text-brand-950"
                        >
                            <Star class="size-3.5" /> Home hero
                        </span>
                    </div>
                    <div class="flex flex-1 flex-col gap-3 p-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <StatusBadge
                                :status="
                                    item.is_published ? 'approved' : 'pending'
                                "
                                :label="
                                    item.is_published ? 'Published' : 'Draft'
                                "
                            />
                            <span class="text-[0.85rem] text-muted-foreground">
                                {{ item.show_under_name ?? 'Media Gallery' }}
                                <template
                                    v-if="
                                        item.show_under_name &&
                                        item.show_in_gallery
                                    "
                                    >+ Media Gallery</template
                                >
                            </span>
                        </div>
                        <p class="flex-1 text-[0.95rem]">
                            {{ item.caption ?? item.alt_text ?? 'No caption' }}
                        </p>
                        <div class="flex items-center gap-1">
                            <button
                                type="button"
                                class="rounded p-1.5 hover:bg-secondary disabled:opacity-30"
                                :disabled="position === 0"
                                aria-label="Move earlier"
                                @click="move(item, -1)"
                            >
                                <ArrowUp class="size-4" />
                            </button>
                            <button
                                type="button"
                                class="rounded p-1.5 hover:bg-secondary disabled:opacity-30"
                                :disabled="position === items.length - 1"
                                aria-label="Move later"
                                @click="move(item, 1)"
                            >
                                <ArrowDown class="size-4" />
                            </button>
                            <span
                                v-if="item.file_size"
                                class="ml-auto text-[0.85rem] text-muted-foreground"
                                >{{ item.file_size }}</span
                            >
                        </div>
                        <AdminRowActions
                            :edit-href="edit.url(item.id)"
                            :destroy-url="destroy.url(item.id)"
                            content-type="gallery"
                            :content-id="item.id"
                            :is-published="item.is_published"
                            :confirm-message="`Remove this ${item.type} from the website? The file will be deleted. To hide it without deleting it, edit it and untick Published.`"
                        />
                    </div>
                </li>
            </ul>

            <PortalEmptyState
                v-else
                :icon="Images"
                :title="
                    underLabel
                        ? `Nothing is shown under ${underLabel} yet`
                        : 'The gallery is empty'
                "
            >
                Add photographs and videos from CHICD's work and choose where
                each one appears.
            </PortalEmptyState>
        </div>
    </div>
</template>
