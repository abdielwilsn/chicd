<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import CallToAction from '@/components/site/CallToAction.vue';
import PageHeader from '@/components/site/PageHeader.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import about from '@/routes/about';
import getInvolved from '@/routes/get-involved';
import policies from '@/routes/policies';
import type { TeamSectionGroup } from '@/types';

defineProps<{
    /** The people listed on the page, grouped by section. */
    teamSections: TeamSectionGroup[];
    /** The page is hidden; an administrator is checking it. */
    isHiddenFromVisitors: boolean;
}>();
</script>

<template>
    <Head title="Leadership & Team" />

    <div>
        <PageHeader
            eyebrow="About CHICD"
            title="Leadership & Team"
            :breadcrumbs="[
                { title: 'About Us', href: about.index.url() },
                { title: 'Leadership & Team', href: about.leadership.url() },
            ]"
        >
            <p>
                CHICD is building a multidisciplinary organisation that brings
                together expertise in public health, research, psychology,
                innovation, programme development and community engagement.
            </p>
        </PageHeader>

        <p
            v-if="isHiddenFromVisitors"
            class="border-b-4 border-sun-400 bg-sun-100 py-4 text-center font-semibold text-brand-950"
            role="status"
        >
            This page is hidden from visitors. Only administrators can see it.
            Show it from the Team page in the admin area.
        </p>

        <section
            v-for="group in teamSections"
            :key="group.section"
            class="border-t border-stone-200 py-20 sm:py-24"
            :aria-labelledby="`team-${group.section}`"
        >
            <div class="site-container">
                <p class="site-label mb-5">Meet the people</p>
                <h2 :id="`team-${group.section}`" class="site-heading">
                    {{ group.label }}
                </h2>
                <ul
                    class="mt-12 grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <li
                        v-for="member in group.members"
                        :key="member.id"
                        class="border-t-[5px] border-brand-600 pt-6"
                    >
                        <img
                            v-if="member.photo_url"
                            :src="member.photo_url"
                            :alt="`Photograph of ${member.name}`"
                            loading="lazy"
                            class="aspect-square w-full max-w-[16rem] object-cover"
                        />
                        <div
                            v-else
                            class="flex aspect-square w-full max-w-[16rem] items-center justify-center bg-cream font-display text-6xl font-extrabold text-brand-700"
                            aria-hidden="true"
                        >
                            {{ member.initials }}
                        </div>
                        <h3
                            class="mt-5 font-heading text-xl leading-snug font-bold text-ink"
                        >
                            {{ member.name }}
                        </h3>
                        <p
                            class="mt-1 font-display text-[1rem] font-bold tracking-[0.08em] text-sun-700 uppercase"
                        >
                            {{ member.position }}
                        </p>
                        <p
                            v-if="member.bio"
                            class="mt-3 leading-relaxed whitespace-pre-line text-stone-700"
                        >
                            {{ member.bio }}
                        </p>
                    </li>
                </ul>
            </div>
        </section>

        <section class="bg-white py-20 sm:py-24">
            <div class="site-container">
                <div class="max-w-4xl">
                    <p
                        class="font-heading text-[1.3rem] leading-snug font-semibold text-brand-900 sm:text-[1.6rem] lg:text-[2rem]"
                    >
                        We believe responsible leadership involves sound
                        decision-making, ethical conduct, effective stewardship
                        of resources and accountability to the communities and
                        partners who place their trust in our work.
                    </p>
                    <SiteButton
                        :href="policies.index.url()"
                        variant="outline"
                        class="mt-9"
                    >
                        View Our Policies and Reports
                    </SiteButton>
                </div>
            </div>
        </section>

        <CallToAction title="Bring your expertise to CHICD">
            <p>
                We welcome professionals, volunteers, consultants and technical
                partners who share our commitment to communities.
            </p>
            <template #actions>
                <SiteButton :href="getInvolved.volunteer.url()" variant="primary">
                    Volunteer With Us
                </SiteButton>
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
