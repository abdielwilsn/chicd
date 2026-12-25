<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Mail, MapPin, Phone } from '@lucide/vue';
import { computed } from 'vue';
import MenuLink from '@/components/site/MenuLink.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import SiteLogo from '@/components/site/SiteLogo.vue';
import SocialLinks from '@/components/site/SocialLinks.vue';
import { useFlagshipProgrammes } from '@/composables/useFlagshipProgrammes';
import {
    applyMenuChanges,
    footerPolicyLinks,
    footerQuickLinks,
} from '@/lib/siteContent';
import { login } from '@/routes';
import policies from '@/routes/policies';

const page = usePage();
const contact = computed(() => page.props.site.contact);
const programmes = useFlagshipProgrammes();
const quickLinks = computed(() =>
    applyMenuChanges(footerQuickLinks, page.props.site.menus?.quick),
);
const policyLinks = computed(() =>
    applyMenuChanges(footerPolicyLinks, page.props.site.menus?.policies),
);
const year = new Date().getFullYear();
</script>

<template>
    <footer class="border-t-[6px] border-sun-400 bg-white text-stone-700">
        <div
            class="site-container grid grid-cols-2 gap-x-6 gap-y-12 py-16 lg:grid-cols-12 lg:gap-8"
        >
            <div class="col-span-2 lg:col-span-4">
                <SiteLogo />
                <p
                    class="mt-6 font-heading text-lg leading-snug text-brand-900"
                >
                    Centre for Health Innovation and Community Development
                    (CHICD)
                </p>
                <p class="mt-3 max-w-sm text-[0.98rem] leading-relaxed">
                    Advancing innovative solutions and inclusive community
                    development for healthier lives and sustainable
                    opportunities.
                </p>
                <ul class="mt-6 space-y-3 text-[0.98rem]">
                    <li v-if="contact.address" class="flex gap-3">
                        <MapPin class="mt-1 size-4 shrink-0 text-sun-500" />
                        <address class="whitespace-pre-line not-italic">
                            {{ contact.address }}
                        </address>
                    </li>
                    <li v-if="contact.email" class="flex gap-3">
                        <Mail class="mt-1 size-4 shrink-0 text-sun-500" />
                        <a
                            :href="`mailto:${contact.email}`"
                            class="hover:text-brand-700"
                            >{{ contact.email }}</a
                        >
                    </li>
                    <li v-if="contact.phone" class="flex gap-3">
                        <Phone class="mt-1 size-4 shrink-0 text-sun-500" />
                        <a
                            :href="`tel:${contact.phone}`"
                            class="hover:text-brand-700"
                            >{{ contact.phone }}</a
                        >
                    </li>
                </ul>
                <SocialLinks class="mt-6" />
            </div>

            <nav aria-label="Quick links" class="lg:col-span-2 lg:col-start-6">
                <h2
                    class="font-display text-lg font-bold tracking-[0.08em] text-brand-900 uppercase"
                >
                    Quick Links
                </h2>
                <ul class="mt-5 space-y-2.5 text-[0.98rem]">
                    <li v-for="link in quickLinks" :key="link.title">
                        <MenuLink
                            :href="link.href"
                            class="hover:text-brand-700"
                            >{{ link.title }}</MenuLink
                        >
                    </li>
                </ul>
            </nav>

            <nav aria-label="Programmes" class="lg:col-span-2">
                <h2
                    class="font-display text-lg font-bold tracking-[0.08em] text-brand-900 uppercase"
                >
                    Programmes
                </h2>
                <ul class="mt-5 space-y-2.5 text-[0.98rem]">
                    <li v-for="programme in programmes" :key="programme.slug">
                        <Link
                            :href="programme.href"
                            class="hover:text-brand-700"
                            >{{ programme.name }}</Link
                        >
                    </li>
                </ul>
            </nav>

            <nav
                aria-label="Policies and accountability"
                class="col-span-2 lg:col-span-3"
            >
                <h2
                    class="font-display text-lg font-bold tracking-[0.08em] text-brand-900 uppercase"
                >
                    Policies &amp; Accountability
                </h2>
                <ul class="mt-5 space-y-2.5 text-[0.98rem]">
                    <li v-for="link in policyLinks" :key="link.title">
                        <MenuLink
                            :href="link.href"
                            class="hover:text-brand-700"
                            >{{ link.title }}</MenuLink
                        >
                    </li>
                </ul>
                <SiteButton
                    :href="policies.feedback.url()"
                    variant="donate"
                    size="sm"
                    class="mt-6"
                >
                    Report a Concern
                </SiteButton>
            </nav>
        </div>

        <div class="border-t border-stone-200">
            <div
                class="site-container flex flex-col gap-3 py-6 text-[0.88rem] text-stone-500 sm:flex-row sm:items-center sm:justify-between"
            >
                <p>
                    &copy; {{ year }} Centre for Health Innovation and Community
                    Development. All Rights Reserved.
                </p>
                <Link :href="login()" class="hover:text-brand-700"
                    >Staff portal</Link
                >
            </div>
        </div>
    </footer>
</template>
