<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ href: string }>();

/** Whether the link stays on this website, where Inertia can follow it. */
const isInternal = computed(() => props.href.startsWith('/'));
</script>

<!-- A link that may lead to a page here or to another website. -->
<template>
    <Link v-if="isInternal" :href="href"><slot /></Link>
    <a v-else :href="href" rel="noopener"><slot /></a>
</template>
