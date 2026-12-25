<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { BookOpen, Briefcase, Clock } from '@lucide/vue';
import EnquiryForm from '@/components/site/EnquiryForm.vue';
import FormPanel from '@/components/site/FormPanel.vue';
import OpportunityCard from '@/components/site/OpportunityCard.vue';
import PageHeader from '@/components/site/PageHeader.vue';
import SectionIntro from '@/components/site/SectionIntro.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import { siteImages } from '@/lib/siteContent';
import getInvolved from '@/routes/get-involved';
import type { Opportunity } from '@/types';
import { usePageText } from '@/composables/usePageText';

const copy = usePageText('volunteer');

defineProps<{
    /** Open volunteer roles. */
    opportunities: Opportunity[];
}>();

const icons = [Briefcase, BookOpen, Clock];
</script>

<template>
    <Head title="Volunteer With Us" />

    <div>
        <PageHeader
            :image="siteImages.volunteer"
            eyebrow="Volunteering"
            :title="copy.text('title')"
            :breadcrumbs="[
                { title: 'Get Involved', href: getInvolved.index.url() },
                { title: 'Volunteering', href: getInvolved.volunteer.url() },
            ]"
        >
            <p v-for="paragraph in copy.paragraphs('intro')" :key="paragraph">
                {{ paragraph }}
            </p>
            <template #actions>
                <SiteButton href="#apply" variant="donate" size="lg">
                    Apply to Volunteer
                </SiteButton>
            </template>
        </PageHeader>

        <section class="py-20 sm:py-24">
            <div class="site-container">
                <SectionIntro
                    eyebrow="How you can help"
                    :title="copy.text('help_title')"
                >
                    <p
                        v-for="paragraph in copy.paragraphs('help_intro')"
                        :key="paragraph"
                    >
                        {{ paragraph }}
                    </p>
                </SectionIntro>
                <ul class="mt-12 grid gap-10 md:grid-cols-3">
                    <li
                        v-for="(item, index) in copy.items('help')"
                        :key="item.title"
                        class="border-t-2 border-brand-700 pt-6"
                    >
                        <component
                            :is="icons[index % icons.length]"
                            class="size-8 text-sun-600"
                            stroke-width="1.6"
                        />
                        <h3
                            class="mt-4 font-display text-[1.7rem] leading-none font-extrabold text-brand-900 uppercase"
                        >
                            {{ item.title }}
                        </h3>
                        <p class="mt-3 leading-relaxed text-stone-700">
                            {{ item.description }}
                        </p>
                    </li>
                </ul>
            </div>
        </section>

        <section
            v-if="opportunities.length"
            class="border-t border-stone-200 py-20 sm:py-24"
        >
            <div class="site-container">
                <div
                    class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between"
                >
                    <SectionIntro
                        eyebrow="Open roles"
                        :title="copy.text('roles_title')"
                    >
                        <p
                            v-for="paragraph in copy.paragraphs('roles_intro')"
                            :key="paragraph"
                        >
                            {{ paragraph }}
                        </p>
                    </SectionIntro>
                    <SiteButton
                        :href="getInvolved.opportunities.url()"
                        variant="outline"
                        class="self-start lg:self-auto"
                    >
                        All Opportunities
                    </SiteButton>
                </div>
                <ul class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <li
                        v-for="opportunity in opportunities"
                        :key="opportunity.id"
                    >
                        <OpportunityCard :opportunity="opportunity" />
                    </li>
                </ul>
            </div>
        </section>

        <section id="apply" class="scroll-mt-28 bg-white py-20 sm:py-24">
            <div class="site-container grid gap-14 lg:grid-cols-12 lg:gap-16">
                <div class="lg:col-span-5">
                    <SectionIntro :title="copy.text('apply_title')">
                        <p
                            v-for="paragraph in copy.paragraphs('apply_text')"
                            :key="paragraph"
                        >
                            {{ paragraph }}
                        </p>
                    </SectionIntro>
                </div>
                <FormPanel class="lg:col-span-7">
                    <EnquiryForm
                        type="volunteer"
                        subject-label="Area of interest"
                        :subject-options="copy.paragraphs('areas')"
                        message-label="Your skills, experience and availability"
                        submit-label="Submit application"
                    />
                </FormPanel>
            </div>
        </section>
    </div>
</template>
