<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import SiteLogoMark from '@/components/site/SiteLogoMark.vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <SiteLogoMark :class="className" v-bind="$attrs" />
</template>
