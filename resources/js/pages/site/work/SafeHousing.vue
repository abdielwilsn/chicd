<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    CircleAlert,
    House,
    KeyRound,
    Lock,
    ShieldCheck,
    UserRound,
} from '@lucide/vue';
import CallToAction from '@/components/site/CallToAction.vue';
import EnquiryForm from '@/components/site/EnquiryForm.vue';
import FormPanel from '@/components/site/FormPanel.vue';
import PageHeader from '@/components/site/PageHeader.vue';
import PlusList from '@/components/site/PlusList.vue';
import ProgrammePhotos from '@/components/site/ProgrammePhotos.vue';
import SectionIntro from '@/components/site/SectionIntro.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import TextWithLink from '@/components/site/TextWithLink.vue';
import { siteImages } from '@/lib/siteContent';
import { donate } from '@/routes';
import getInvolved from '@/routes/get-involved';
import work from '@/routes/work';
import type { MediaItem } from '@/types';
import { usePageText } from '@/composables/usePageText';

const copy = usePageText('safe_housing');

const props = defineProps<{
    /** The main photograph chosen in the gallery, if any. */
    cover: { src: string; alt: string } | null;
    /** Photographs and videos shown under the programme. */
    photos: MediaItem[];
}>();

const donateToSafeHousing = donate.url({ query: { fund: 'safe-housing' } });

const icons = [House, Lock, UserRound, KeyRound];
</script>

<template>
    <Head title="Safe Housing Programme" />

    <div>
        <PageHeader
            :image="props.cover ?? siteImages.safeHousing"
            eyebrow="Safe Housing Programme · An Initiative of CHICD"
            :title="copy.text('title')"
            :breadcrumbs="[
                { title: 'Our Work', href: work.index.url() },
                { title: 'Safe Housing', href: work.safeHousing.url() },
            ]"
        >
            <p v-for="paragraph in copy.paragraphs('intro')" :key="paragraph">
                {{ paragraph }}
            </p>
            <template #actions>
                <SiteButton href="#enquiry" variant="primary" size="lg">
                    Make a Confidential Enquiry
                </SiteButton>
                <SiteButton
                    :href="donateToSafeHousing"
                    variant="donate"
                    size="lg"
                >
                    Support Safe Housing
                </SiteButton>
            </template>
        </PageHeader>

        <div class="site-container mt-10">
            <div
                class="flex items-start gap-3 border-l-4 border-terracotta-600 bg-terracotta-50 px-5 py-4 text-terracotta-800"
            >
                <CircleAlert class="mt-0.5 size-5 shrink-0" />
                <p>
                    <strong>{{ copy.text('emergency_lead') }}</strong
                    >{{ ' '
                    }}<TextWithLink
                        :text="copy.text('emergency_text')"
                        phrase="112"
                        href="tel:112"
                        class="font-bold underline"
                    />
                </p>
            </div>
        </div>

        <section class="py-20 sm:py-24">
            <div class="site-container grid gap-14 lg:grid-cols-12 lg:gap-16">
                <div class="lg:col-span-5">
                    <SectionIntro :title="copy.text('who_title')">
                        <p
                            v-for="paragraph in copy.paragraphs('who_text')"
                            :key="paragraph"
                        >
                            {{ paragraph }}
                        </p>
                    </SectionIntro>
                    <p
                        class="mt-8 border-l-4 border-sun-400 pl-6 font-heading text-[1.15rem] leading-snug font-semibold text-brand-900 sm:text-[1.3rem]"
                    >
                        {{ copy.text('who_highlight') }}
                    </p>
                </div>
                <div class="lg:col-span-7">
                    <p
                        class="font-display text-lg font-bold tracking-[0.08em] text-brand-800 uppercase"
                    >
                        {{ copy.text('who_list_title') }}
                    </p>
                    <ul
                        class="mt-4 divide-y divide-stone-200 border-y border-stone-200"
                    >
                        <li
                            v-for="item in copy.paragraphs('who_list')"
                            :key="item"
                            class="flex gap-4 py-4 leading-relaxed text-ink"
                        >
                            <ShieldCheck
                                class="mt-0.5 size-5 shrink-0 text-brand-600"
                            />
                            {{ item }}
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <section class="bg-white py-20 sm:py-24">
            <div class="site-container">
                <SectionIntro :title="copy.text('provide_title')" />
                <ul class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    <li
                        v-for="(item, index) in copy.items('provide')"
                        :key="item.title"
                        class="flex gap-4 border-t-[5px] border-brand-600 bg-white p-5 sm:block sm:p-7"
                    >
                        <component
                            :is="icons[index % icons.length]"
                            class="size-7 shrink-0 text-brand-700 sm:size-8"
                            stroke-width="1.6"
                        />
                        <div>
                            <h3
                                class="font-heading text-xl font-bold text-ink sm:mt-5"
                            >
                                {{ item.title }}
                            </h3>
                            <p class="mt-2 leading-relaxed text-stone-700">
                                {{ item.description }}
                            </p>
                        </div>
                    </li>
                </ul>

                <div class="mt-12 grid lg:grid-cols-2">
                    <div
                        class="border border-stone-200 bg-white p-8 text-stone-700 sm:p-12"
                    >
                        <h2
                            class="font-heading text-[1.8rem] font-bold text-brand-900"
                        >
                            {{ copy.text('admission_title') }}
                        </h2>
                        <div class="mt-4 space-y-3 leading-relaxed">
                            <p
                                v-for="paragraph in copy.paragraphs(
                                    'admission_text',
                                )"
                                :key="paragraph"
                            >
                                {{ paragraph }}
                            </p>
                        </div>
                    </div>
                    <div class="bg-white p-8 sm:p-12">
                        <h3
                            class="font-display text-xl font-bold tracking-[0.06em] text-brand-800 uppercase"
                        >
                            {{ copy.text('note_title') }}
                        </h3>
                        <p class="mt-3 leading-relaxed text-stone-700">
                            {{ copy.text('note_text') }}
                        </p>
                        <SiteButton
                            href="#enquiry"
                            variant="outline"
                            class="mt-7"
                        >
                            Enquire About Eligibility
                        </SiteButton>
                    </div>
                </div>
            </div>
        </section>

        <section id="enquiry" class="scroll-mt-28 py-20 sm:py-24">
            <div class="site-container grid gap-14 lg:grid-cols-12 lg:gap-16">
                <div class="lg:col-span-5">
                    <SectionIntro
                        eyebrow="Confidential Enquiries"
                        :title="copy.text('enquiry_title')"
                    >
                        <p
                            v-for="paragraph in copy.paragraphs('enquiry_text')"
                            :key="paragraph"
                        >
                            {{ paragraph }}
                        </p>
                    </SectionIntro>
                    <PlusList
                        :items="copy.paragraphs('enquiry_tips')"
                        class="mt-8"
                    />
                </div>
                <FormPanel class="lg:col-span-7">
                    <EnquiryForm
                        type="safe_housing"
                        :show-subject="false"
                        email-or-phone
                        confidential
                        name-label="Name"
                        name-hint="A first name or preferred name is fine."
                        message-label="How can we help?"
                        message-placeholder="Briefly describe your situation or question, and the safest times or ways to reach you."
                        submit-label="Send confidential enquiry"
                    />
                </FormPanel>
            </div>
        </section>

        <ProgrammePhotos :photos="photos" />

        <CallToAction
            eyebrow="Support Safe Housing"
            :title="copy.text('cta_title')"
        >
            <p
                v-for="paragraph in copy.paragraphs('cta_text')"
                :key="paragraph"
            >
                {{ paragraph }}
            </p>
            <template #actions>
                <SiteButton :href="donateToSafeHousing" variant="donate">
                    Donate to Safe Housing
                </SiteButton>
                <SiteButton
                    :href="getInvolved.partnerships.url()"
                    variant="primary"
                >
                    Partner With Us
                </SiteButton>
            </template>
        </CallToAction>
    </div>
</template>
