<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    BadgeCheck,
    ChartColumnIncreasing,
    HandHeart,
    Lightbulb,
    Network,
    Scale,
    Sparkles,
    Users,
} from '@lucide/vue';
import PageHeader from '@/components/site/PageHeader.vue';
import SectionIntro from '@/components/site/SectionIntro.vue';
import about from '@/routes/about';
import { usePageText } from '@/composables/usePageText';

const copy = usePageText('values');

const icons = [
    Scale,
    Lightbulb,
    BadgeCheck,
    Users,
    Sparkles,
    HandHeart,
    Network,
    ChartColumnIncreasing,
];
</script>

<template>
    <Head title="Vision, Mission & Values" />

    <div>
        <PageHeader
            eyebrow="About CHICD"
            :title="copy.text('title')"
            :breadcrumbs="[
                { title: 'About Us', href: about.index.url() },
                { title: 'Vision, Mission & Values', href: about.values.url() },
            ]"
        />

        <section class="py-20 sm:py-24">
            <div class="site-container grid gap-6 lg:grid-cols-2">
                <article
                    class="border border-stone-200 bg-white p-8 text-brand-900 sm:p-12"
                >
                    <h2
                        class="font-display text-2xl font-extrabold tracking-[0.06em] text-brand-700 uppercase"
                    >
                        {{ copy.text('vision_title') }}
                    </h2>
                    <p
                        class="mt-6 font-heading text-[1.3rem] leading-snug font-semibold sm:text-[1.6rem] lg:text-[1.9rem]"
                    >
                        {{ copy.text('vision') }}
                    </p>
                </article>
                <article class="bg-sun-400 p-8 text-brand-950 sm:p-12">
                    <h2
                        class="font-display text-2xl font-extrabold tracking-[0.06em] text-brand-900 uppercase"
                    >
                        {{ copy.text('mission_title') }}
                    </h2>
                    <p
                        class="mt-6 font-heading text-[1.3rem] leading-snug font-semibold sm:text-[1.6rem] lg:text-[1.9rem]"
                    >
                        {{ copy.text('mission') }}
                    </p>
                </article>
            </div>
        </section>

        <section class="bg-white py-20 sm:py-24">
            <div class="site-container">
                <SectionIntro :title="copy.text('values_title')">
                    <p
                        v-for="paragraph in copy.paragraphs('values_intro')"
                        :key="paragraph"
                    >
                        {{ paragraph }}
                    </p>
                </SectionIntro>
                <ul
                    class="mt-14 grid gap-x-10 gap-y-12 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <li
                        v-for="(value, index) in copy.items('values')"
                        :key="value.title"
                        class="border-t-2 border-brand-700 pt-6"
                    >
                        <component
                            :is="icons[index % icons.length]"
                            class="size-7 text-sun-600"
                            stroke-width="1.75"
                        />
                        <h3
                            class="mt-4 font-display text-[1.6rem] leading-none font-extrabold text-brand-900 uppercase"
                        >
                            {{ value.title }}
                        </h3>
                        <p class="mt-3 leading-relaxed text-stone-700">
                            {{ value.description }}
                        </p>
                    </li>
                </ul>
            </div>
        </section>
    </div>
</template>
