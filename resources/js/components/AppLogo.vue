<script setup lang="ts">
import SiteLogoMark from '@/components/site/SiteLogoMark.vue';
</script>

<template>
    <span class="flex size-8 shrink-0 items-center justify-center">
        <SiteLogoMark
            class="size-8 dark:rounded-full dark:bg-white dark:p-0.5"
        />
    </span>
    <span class="ml-1 flex min-w-0 flex-col leading-none">
        <span
            class="font-display text-[1.45rem] leading-[0.85] font-extrabold tracking-[0.02em] text-brand-900 dark:text-white"
            >CHICD</span
        >
        <span
            class="mt-1 font-display text-[0.72rem] font-bold tracking-[0.14em] text-brand-700 uppercase dark:text-sun-300"
            >Staff portal</span
        >
    </span>
</template>
