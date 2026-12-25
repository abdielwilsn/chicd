<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import CallToAction from '@/components/site/CallToAction.vue';
import LinkCard from '@/components/site/LinkCard.vue';
import PageHeader from '@/components/site/PageHeader.vue';
import PlusList from '@/components/site/PlusList.vue';
import SectionIntro from '@/components/site/SectionIntro.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import SitePhoto from '@/components/site/SitePhoto.vue';
import { siteImages } from '@/lib/siteContent';
import { donate } from '@/routes';
import about from '@/routes/about';
import getInvolved from '@/routes/get-involved';
import work from '@/routes/work';
import { usePageText } from '@/composables/usePageText';

const copy = usePageText('about');

const aboutPageLinks = [
    { href: about.story.url(), image: siteImages.story },
    { href: about.values.url(), image: siteImages.health },
    { href: about.leadership.url(), image: siteImages.community },
];

/** The Leadership & Team page is left out while it is hidden. */
const page = usePage();
const aboutPages = computed(() =>
    copy
        .items('cards')
        .map((card, index) => ({ ...card, ...aboutPageLinks[index] }))
        .filter(
            (aboutPage) =>
                page.props.site.showTeamPage ||
                aboutPage.href !== about.leadership.url(),
        ),
);
</script>

<template>
    <Head title="About Us" />

    <div>
        <PageHeader
            :image="siteImages.community"
            eyebrow="About CHICD"
            :title="copy.text('title')"
            :breadcrumbs="[{ title: 'About Us', href: about.index.url() }]"
        >
            <p v-for="paragraph in copy.paragraphs('intro')" :key="paragraph">
                {{ paragraph }}
            </p>
        </PageHeader>

        <section class="py-20 sm:py-24">
            <div class="site-container grid gap-14 lg:grid-cols-12 lg:gap-16">
                <div class="lg:col-span-7">
                    <SectionIntro :title="copy.text('who_title')" />
                    <div class="site-prose mt-6">
                        <p
                            v-for="paragraph in copy.paragraphs('who_text')"
                            :key="paragraph"
                        >
                            {{ paragraph }}
                        </p>
                    </div>
                    <p
                        class="mt-8 border-l-4 border-sun-400 pl-6 font-heading text-[1.15rem] leading-snug font-semibold text-brand-900 sm:text-[1.35rem]"
                    >
                        {{ copy.text('who_highlight') }}
                    </p>
                </div>
                <div class="lg:col-span-5">
                    <SitePhoto
                        :image="siteImages.livelihoods"
                        offset="sun"
                        image-class="aspect-[4/5]"
                    />
                </div>
            </div>

            <div class="site-container mt-20">
                <h2 class="site-label">More about CHICD</h2>
                <div class="mt-8 grid gap-6 md:grid-cols-3">
                    <LinkCard
                        v-for="page in aboutPages"
                        :key="page.title"
                        :href="page.href"
                        :title="page.title"
                        :description="page.description"
                        :image="page.image"
                    />
                </div>
            </div>
        </section>

        <section id="approach" class="scroll-mt-28 bg-white py-20 sm:py-24">
            <div class="site-container">
                <SectionIntro :title="copy.text('approach_title')">
                    <p
                        v-for="paragraph in copy.paragraphs('approach_intro')"
                        :key="paragraph"
                    >
                        {{ paragraph }}
                    </p>
                </SectionIntro>
                <ol class="mt-14 border-t border-stone-300">
                    <li
                        v-for="(item, index) in copy.items('approach')"
                        :key="item.title"
                        class="grid gap-6 border-b border-stone-300 py-10 lg:grid-cols-12 lg:gap-12"
                    >
                        <div class="lg:col-span-4">
                            <span
                                class="font-display text-4xl leading-none font-extrabold text-sun-600"
                                >0{{ index + 1 }}</span
                            >
                            <h3
                                class="mt-3 font-heading text-[1.5rem] leading-snug font-bold text-ink"
                            >
                                {{ item.title }}
                            </h3>
                        </div>
                        <div class="site-prose lg:col-span-8">
                            <p
                                v-for="paragraph in item.paragraphs"
                                :key="paragraph"
                            >
                                {{ paragraph }}
                            </p>
                        </div>
                    </li>
                </ol>
            </div>
        </section>

        <section class="py-20 sm:py-24">
            <div class="site-container">
                <SectionIntro :title="copy.text('work_with_title')">
                    <p
                        v-for="paragraph in copy.paragraphs('work_with_intro')"
                        :key="paragraph"
                    >
                        {{ paragraph }}
                    </p>
                </SectionIntro>
                <div class="mt-12 grid gap-10 md:grid-cols-2 lg:gap-16">
                    <div class="border-t-[5px] border-brand-600 pt-6">
                        <h3 class="font-heading text-xl font-bold text-ink">
                            {{ copy.text('people_title') }}
                        </h3>
                        <p class="mt-1 mb-5 text-stone-600">
                            {{ copy.text('people_note') }}
                        </p>
                        <PlusList
                            :items="copy.paragraphs('people')"
                            :columns="2"
                        />
                    </div>
                    <div class="border-t-[5px] border-sun-400 pt-6">
                        <h3 class="font-heading text-xl font-bold text-ink">
                            {{ copy.text('institutions_title') }}
                        </h3>
                        <p class="mt-1 mb-5 text-stone-600">
                            {{ copy.text('institutions_note') }}
                        </p>
                        <PlusList
                            :items="copy.paragraphs('institutions')"
                            :columns="2"
                        />
                    </div>
                </div>
                <p
                    class="mt-14 max-w-3xl font-heading text-[1.15rem] leading-snug font-semibold text-brand-900 sm:text-[1.35rem]"
                >
                    {{ copy.text('work_with_closing') }}
                </p>
            </div>
        </section>

        <CallToAction :title="copy.text('cta_title')">
            <p
                v-for="paragraph in copy.paragraphs('cta_text')"
                :key="paragraph"
            >
                {{ paragraph }}
            </p>
            <template #actions>
                <SiteButton
                    :href="getInvolved.partnerships.url()"
                    variant="primary"
                >
                    Partner With Us
                </SiteButton>
                <SiteButton :href="work.index.url()" variant="outline">
                    Explore Our Work
                </SiteButton>
                <!-- <SiteButton :href="donate.url()" variant="donate">
                    Support CHICD
                </SiteButton> -->
            </template>
        </CallToAction>
    </div>
</template>
