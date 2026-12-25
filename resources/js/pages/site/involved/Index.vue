<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import CallToAction from '@/components/site/CallToAction.vue';
import LinkCard from '@/components/site/LinkCard.vue';
import PageHeader from '@/components/site/PageHeader.vue';
import SectionIntro from '@/components/site/SectionIntro.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import { siteImages } from '@/lib/siteContent';
import getInvolved from '@/routes/get-involved';
import { usePageText } from '@/composables/usePageText';

const copy = usePageText('get_involved');

/** Where each card leads. Its wording is edited under Page text. */
const wayLinks = [
    {
        href: getInvolved.partnerships.url(),
        cta: 'Explore Partnerships',
        image: siteImages.livelihoods,
        accent: 'border-brand-600',
    },
    {
        href: getInvolved.volunteer.url(),
        cta: 'Apply to Volunteer',
        image: siteImages.volunteer,
        accent: 'border-sun-400',
    },
    {
        href: getInvolved.support.url(),
        cta: 'Support Our Programmes',
        image: siteImages.surl,
        accent: 'border-terracotta-600',
    },
    {
        href: getInvolved.opportunities.url(),
        cta: 'View Opportunities',
        image: siteImages.education,
        accent: 'border-brand-600',
    },
    {
        href: `${getInvolved.partnerships.url()}#research`,
        cta: 'Collaborate With Us',
        image: siteImages.research,
        accent: 'border-forest-600',
    },
    {
        href: `${getInvolved.partnerships.url()}#corporate`,
        cta: 'Become a Partner',
        image: siteImages.hero,
        accent: 'border-olive-600',
    },
];

const ways = computed(() =>
    copy.items('ways').map((way, index) => ({ ...way, ...wayLinks[index] })),
);
</script>

<template>
    <Head title="Get Involved" />

    <div>
        <PageHeader
            :image="siteImages.training"
            eyebrow="Get Involved"
            :title="copy.text('title')"
            :breadcrumbs="[
                { title: 'Get Involved', href: getInvolved.index.url() },
            ]"
        >
            <p v-for="paragraph in copy.paragraphs('intro')" :key="paragraph">
                {{ paragraph }}
            </p>
            <template #actions>
                <SiteButton
                    :href="getInvolved.partnerships.url()"
                    variant="donate"
                    size="lg"
                >
                    Partner With Us
                </SiteButton>
                <SiteButton
                    :href="getInvolved.volunteer.url()"
                    variant="outline"
                    size="lg"
                >
                    Become a Volunteer
                </SiteButton>
            </template>
        </PageHeader>

        <section class="py-20 sm:py-24">
            <div class="site-container">
                <SectionIntro :title="copy.text('ways_title')" />
                <ul class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-6">
                    <li
                        v-for="way in ways"
                        :key="way.title"
                        class="lg:col-span-2"
                    >
                        <LinkCard
                            :href="way.href"
                            :title="way.title"
                            :description="way.description"
                            :image="way.image"
                            :cta="way.cta"
                            :accent="way.accent"
                        />
                    </li>
                </ul>
            </div>
        </section>

        <CallToAction
            tone="sun"
            eyebrow="Let's Work Together"
            :title="copy.text('cta_title')"
        >
            <p
                v-for="paragraph in copy.paragraphs('cta_text')"
                :key="paragraph"
            >
                {{ paragraph }}
            </p>
            <template #actions>
                <SiteButton :href="`${getInvolved.partnerships.url()}#enquiry`">
                    Contact Our Partnerships Team
                </SiteButton>
            </template>
        </CallToAction>
    </div>
</template>
