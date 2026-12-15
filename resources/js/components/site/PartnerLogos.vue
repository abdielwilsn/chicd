<script setup lang="ts">
import type { Partner } from '@/types';

defineProps<{
    partners: Partner[];
}>();
</script>

<!--
    The partners' logos in an even grid. A partner without a logo is shown
    by name; one with a website links to it.
-->
<template>
    <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        <li v-for="partner in partners" :key="partner.id">
            <component
                :is="partner.website_url ? 'a' : 'div'"
                :href="partner.website_url ?? undefined"
                :target="partner.website_url ? '_blank' : undefined"
                :rel="partner.website_url ? 'noopener' : undefined"
                class="flex h-28 items-center justify-center bg-white p-5 ring-1 ring-stone-200 transition-shadow"
                :class="{
                    'hover:shadow-md hover:ring-brand-600': partner.website_url,
                }"
            >
                <img
                    v-if="partner.logo_url"
                    :src="partner.logo_url"
                    :alt="partner.name"
                    loading="lazy"
                    class="max-h-full max-w-full object-contain"
                />
                <span
                    v-else
                    class="text-center font-heading leading-snug font-bold text-brand-800"
                    >{{ partner.name }}</span
                >
            </component>
        </li>
    </ul>
</template>
