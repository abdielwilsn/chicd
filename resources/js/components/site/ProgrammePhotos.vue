<script setup lang="ts">
import MediaGrid from '@/components/site/MediaGrid.vue';
import SectionIntro from '@/components/site/SectionIntro.vue';
import type { MediaItem } from '@/types';

defineProps<{
    photos: MediaItem[];
}>();
</script>

<!-- The photographs and videos chosen for a programme page, if any. -->
<template>
    <section v-if="photos.length" class="bg-white py-20 sm:py-24">
        <div class="site-container">
            <SectionIntro eyebrow="Gallery" title="Photographs" />
            <MediaGrid :items="photos" class="mt-10" />
        </div>
    </section>
</template>
