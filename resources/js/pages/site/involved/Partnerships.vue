<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Building2, Handshake, Microscope } from '@lucide/vue';
import EnquiryForm from '@/components/site/EnquiryForm.vue';
import FormPanel from '@/components/site/FormPanel.vue';
import PageHeader from '@/components/site/PageHeader.vue';
import PartnerLogos from '@/components/site/PartnerLogos.vue';
import PlusList from '@/components/site/PlusList.vue';
import SectionIntro from '@/components/site/SectionIntro.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import { siteImages } from '@/lib/siteContent';
import getInvolved from '@/routes/get-involved';
import type { Partner } from '@/types';
import { usePageText } from '@/composables/usePageText';

const copy = usePageText('partnerships');

defineProps<{
    /** The partners published in the admin area. */
    partners: Partner[];
}>();

/** Each card's place on the page. Its wording is edited under Page text. */
const typeStyles = [
    { id: 'partner', icon: Handshake, accent: 'border-brand-600' },
    { id: 'research', icon: Microscope, accent: 'border-forest-600' },
    { id: 'corporate', icon: Building2, accent: 'border-sun-400' },
];

const partnershipTypes = computed(() =>
    typeStyles.map((style, index) => ({
        ...style,
        title: copy.items('types')[index]?.title,
        description: copy.items('types')[index]?.description,
    })),
);
</script>

<template>
    <Head title="Partnerships" />

    <div>
        <PageHeader
            :image="siteImages.livelihoods"
            eyebrow="Partnerships"
            :title="copy.text('title')"
            :breadcrumbs="[
                { title: 'Get Involved', href: getInvolved.index.url() },
                { title: 'Partnerships', href: getInvolved.partnerships.url() },
            ]"
        >
            <p v-for="paragraph in copy.paragraphs('intro')" :key="paragraph">
                {{ paragraph }}
            </p>
            <template #actions>
                <SiteButton href="#enquiry" variant="donate" size="lg">
                    Contact Our Partnerships Team
                </SiteButton>
            </template>
        </PageHeader>

        <section class="py-20 sm:py-24">
            <div class="site-container grid gap-14 lg:grid-cols-12 lg:gap-16">
                <div class="lg:col-span-7">
                    <SectionIntro
                        eyebrow="Work With Us"
                        :title="copy.text('work_title')"
                    >
                        <p
                            v-for="paragraph in copy.paragraphs('work_text')"
                            :key="paragraph"
                        >
                            {{ paragraph }}
                        </p>
                    </SectionIntro>
                </div>
                <aside
                    class="self-start border-t-[6px] border-sun-400 bg-white p-8 lg:col-span-5"
                >
                    <h3
                        class="font-display text-xl font-bold tracking-[0.06em] text-brand-800 uppercase"
                    >
                        {{ copy.text('opportunities_title') }}
                    </h3>
                    <PlusList
                        :items="copy.paragraphs('opportunities')"
                        class="mt-5"
                    />
                </aside>
            </div>
        </section>

        <section
            v-if="partners.length"
            id="our-partners"
            class="scroll-mt-28 border-t border-stone-200 py-20 sm:py-24"
        >
            <div class="site-container">
                <SectionIntro
                    eyebrow="Our Partners"
                    :title="copy.text('partners_title')"
                />
                <PartnerLogos :partners="partners" class="mt-10" />
            </div>
        </section>

        <section class="bg-white py-20 sm:py-24">
            <div class="site-container grid gap-6 lg:grid-cols-3">
                <article
                    v-for="type in partnershipTypes"
                    :id="type.id"
                    :key="type.id"
                    class="flex scroll-mt-32 gap-4 border-t-[5px] bg-white p-5 sm:block sm:p-8"
                    :class="type.accent"
                >
                    <component
                        :is="type.icon"
                        class="size-7 shrink-0 text-brand-700 sm:size-8"
                        stroke-width="1.6"
                    />
                    <div>
                        <h2
                            class="font-heading text-xl leading-snug font-bold text-ink sm:mt-5"
                        >
                            {{ type.title }}
                        </h2>
                        <p class="mt-2 leading-relaxed text-stone-700">
                            {{ type.description }}
                        </p>
                    </div>
                </article>
            </div>
        </section>

        <section id="enquiry" class="scroll-mt-28 py-20 sm:py-24">
            <div class="site-container grid gap-14 lg:grid-cols-12 lg:gap-16">
                <div class="lg:col-span-5">
                    <SectionIntro
                        eyebrow="Let's Work Together"
                        :title="copy.text('enquiry_title')"
                    >
                        <p
                            v-for="paragraph in copy.paragraphs('enquiry_text')"
                            :key="paragraph"
                        >
                            {{ paragraph }}
                        </p>
                    </SectionIntro>
                </div>
                <FormPanel class="lg:col-span-7">
                    <EnquiryForm
                        type="partnership"
                        show-organisation
                        subject-label="Type of partnership"
                        :subject-options="copy.paragraphs('subjects')"
                        message-label="Tell us about your idea or organisation"
                        submit-label="Send partnership enquiry"
                    />
                </FormPanel>
            </div>
        </section>
    </div>
</template>
