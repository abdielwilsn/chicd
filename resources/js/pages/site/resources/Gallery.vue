<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Images } from '@lucide/vue';
import { computed, ref } from 'vue';
import EmptyState from '@/components/site/EmptyState.vue';
import MediaGrid from '@/components/site/MediaGrid.vue';
import PageHeader from '@/components/site/PageHeader.vue';
import { siteImages } from '@/lib/siteContent';
import resources from '@/routes/resources';
import type { MediaItem } from '@/types';

const props = defineProps<{
    items: MediaItem[];
}>();

/** The programme chosen to filter by, or null for everything. */
const programme = ref<string | null>(null);

/** The programmes the gallery has photographs for, in first-seen order. */
const programmes = computed(() => {
    const seen = new Map<string, string>();

    for (const item of props.items) {
        if (item.shown_under && item.shown_under_label) {
            seen.set(item.shown_under, item.shown_under_label);
        }
    }

    return [...seen].map(([value, label]) => ({ value, label }));
});

const shownItems = computed(() =>
    programme.value === null
        ? props.items
        : props.items.filter((item) => item.shown_under === programme.value),
);
</script>

<template>
    <Head title="Media Gallery">
        <meta
            name="description"
            content="Photographs and videos from CHICD's programmes and community work."
        />
    </Head>

    <div>
        <PageHeader
            :image="siteImages.volunteer"
            eyebrow="Resources"
            title="Media Gallery"
            :breadcrumbs="[
                { title: 'Resources', href: resources.research.url() },
                { title: 'Media Gallery', href: resources.gallery.url() },
            ]"
        >
            <p>
                Photographs and videos from our programmes, community activities
                and events.
            </p>
        </PageHeader>

        <section class="py-20 sm:py-24">
            <div class="site-container">
                <template v-if="items.length">
                    <div
                        v-if="programmes.length"
                        class="mb-8 flex flex-wrap gap-2"
                        role="group"
                        aria-label="Show photographs from"
                    >
                        <button
                            v-for="option in [
                                { value: null, label: 'All' },
                                ...programmes,
                            ]"
                            :key="option.value ?? 'all'"
                            type="button"
                            class="rounded-[3px] border-2 px-4 py-1.5 font-semibold"
                            :class="
                                programme === option.value
                                    ? 'border-brand-700 bg-brand-700 text-white'
                                    : 'border-stone-300 hover:border-brand-700'
                            "
                            :aria-pressed="programme === option.value"
                            @click="programme = option.value"
                        >
                            {{ option.label }}
                        </button>
                    </div>
                    <MediaGrid :items="shownItems" />
                </template>
                <EmptyState
                    v-else
                    :icon="Images"
                    title="Photographs and videos will appear here soon"
                >
                    <p>
                        We are gathering images from our programmes and
                        community activities, shared with the consent of the
                        people involved.
                    </p>
                </EmptyState>
            </div>
        </section>
    </div>
</template>
