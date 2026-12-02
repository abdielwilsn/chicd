<script setup lang="ts">
import FeatureSplit from '@/components/site/FeatureSplit.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import type { AddedProgramme } from '@/types';

type Props = {
    programme: AddedProgramme;
    /** Alternate the photo side down a list of programmes. */
    variant?: 'cream' | 'brand';
};

withDefaults(defineProps<Props>(), {
    variant: 'cream',
});
</script>

<!-- An admin-added programme, styled like the flagship programme features. -->
<template>
    <FeatureSplit
        :image="programme.image"
        :tone="variant"
        :reverse="variant === 'brand'"
    >
        <p
            v-if="programme.tagline"
            class="font-display text-[1rem] font-bold tracking-[0.12em] text-sun-700 uppercase"
        >
            {{ programme.tagline }}
        </p>
        <h3
            class="mt-3 font-heading text-[1.6rem] leading-tight font-bold text-ink sm:text-[2.2rem]"
        >
            {{ programme.name }}
        </h3>
        <div class="site-prose mt-5">
            <p v-for="paragraph in programme.summary" :key="paragraph">
                {{ paragraph }}
            </p>
        </div>
        <SiteButton
            :href="programme.url"
            variant="link"
            class="mt-7 self-start"
        >
            Learn About {{ programme.name }}
        </SiteButton>
    </FeatureSplit>
</template>
