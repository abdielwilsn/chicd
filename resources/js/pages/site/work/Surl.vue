<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import CallToAction from '@/components/site/CallToAction.vue';
import PageHeader from '@/components/site/PageHeader.vue';
import SectionIntro from '@/components/site/SectionIntro.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import ProgrammePhotos from '@/components/site/ProgrammePhotos.vue';
import SitePhoto from '@/components/site/SitePhoto.vue';
import { siteImages, surlProjectIcons } from '@/lib/siteContent';
import { donate } from '@/routes';
import getInvolved from '@/routes/get-involved';
import work from '@/routes/work';
import type { MediaItem } from '@/types';
import { usePageText } from '@/composables/usePageText';

const copy = usePageText('surl');

const props = defineProps<{
    /** The main photograph chosen in the gallery, if any. */
    cover: { src: string; alt: string } | null;
    /** Photographs and videos shown under the programme. */
    photos: MediaItem[];
}>();

const donateToSurl = donate.url({ query: { fund: 'surl' } });
</script>

<template>
    <Head title="Show Up Ready to Learn (SURL)" />

    <div>
        <PageHeader
            :image="props.cover ?? siteImages.surl"
            eyebrow="Show Up Ready to Learn (SURL)"
            :title="copy.text('title')"
            :breadcrumbs="[
                { title: 'Our Work', href: work.index.url() },
                { title: 'SURL', href: work.surl.url() },
            ]"
        >
            <p v-for="paragraph in copy.paragraphs('intro')" :key="paragraph">
                {{ paragraph }}
            </p>
            <template #actions>
                <SiteButton :href="donateToSurl" variant="donate" size="lg">
                    Support SURL
                </SiteButton>
                <SiteButton href="#projects" variant="outline" size="lg">
                    Explore Our Projects
                </SiteButton>
            </template>
        </PageHeader>

        <section class="py-20 sm:py-24">
            <div
                class="site-container grid items-center gap-14 lg:grid-cols-12 lg:gap-16"
            >
                <div class="lg:col-span-6">
                    <SectionIntro
                        eyebrow="Why SURL"
                        :title="copy.text('why_title')"
                    >
                        <p
                            v-for="paragraph in copy.paragraphs('why_text')"
                            :key="paragraph"
                        >
                            {{ paragraph }}
                        </p>
                    </SectionIntro>
                    <figure class="mt-9 border-l-4 border-sun-400 pl-6">
                        <blockquote
                            class="font-heading text-[1.15rem] leading-snug font-semibold text-brand-900 sm:text-[1.3rem]"
                        >
                            {{ copy.text('quote') }}
                        </blockquote>
                        <figcaption
                            class="mt-3 font-display font-bold tracking-[0.08em] text-sun-700 uppercase"
                        >
                            {{ copy.text('quote_caption') }}
                        </figcaption>
                    </figure>
                </div>
                <div class="lg:col-span-6">
                    <SitePhoto
                        :image="siteImages.surlReading"
                        offset="sun"
                        image-class="aspect-[4/3]"
                    />
                </div>
            </div>
        </section>

        <section id="projects" class="scroll-mt-28 bg-white py-20 sm:py-24">
            <div class="site-container">
                <SectionIntro
                    eyebrow="Our Projects"
                    :title="copy.text('projects_title')"
                />
                <ul class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <li
                        v-for="(project, index) in copy.items('projects')"
                        :key="project.title"
                        class="flex flex-col border-t-[5px] border-sun-400 bg-white p-7"
                    >
                        <div class="flex items-center justify-between">
                            <component
                                :is="
                                    surlProjectIcons[
                                        index % surlProjectIcons.length
                                    ]
                                "
                                class="size-8 text-brand-700"
                                stroke-width="1.6"
                            />
                            <span
                                class="font-display text-2xl font-extrabold text-sun-600"
                                >0{{ index + 1 }}</span
                            >
                        </div>
                        <h3
                            class="mt-5 font-heading text-xl leading-snug font-bold text-ink"
                        >
                            {{ project.title }}
                        </h3>
                        <p class="mt-2 leading-relaxed text-stone-700">
                            {{ project.description }}
                        </p>
                    </li>
                </ul>
            </div>
        </section>

        <ProgrammePhotos :photos="photos" />

        <CallToAction tone="sun" :title="copy.text('cta_title')">
            <p
                v-for="paragraph in copy.paragraphs('cta_text')"
                :key="paragraph"
            >
                {{ paragraph }}
            </p>
            <template #actions>
                <SiteButton :href="donateToSurl">Donate to SURL</SiteButton>
                <SiteButton
                    :href="getInvolved.partnerships.url()"
                    variant="outline"
                >
                    Partner With Us
                </SiteButton>
            </template>
        </CallToAction>
    </div>
</template>
