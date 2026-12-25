<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Contact } from '@lucide/vue';
import AdminField from '@/components/admin/AdminField.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import { Spinner } from '@/components/ui/spinner';
import { edit, update } from '@/routes/admin/website-settings';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Contact details', href: edit() }],
    },
});

type Network = 'facebook' | 'instagram' | 'tiktok' | 'linkedin';

const networks: { key: Network; label: string }[] = [
    { key: 'facebook', label: 'Facebook' },
    { key: 'instagram', label: 'Instagram' },
    { key: 'tiktok', label: 'TikTok' },
    { key: 'linkedin', label: 'LinkedIn' },
];

const props = defineProps<{
    contact: {
        address: string | null;
        email: string | null;
        phone: string | null;
    };
    /** The office entrance's map pin as "latitude, longitude", or empty. */
    mapPin: string;
    social: Partial<Record<Network, string>>;
}>();

const form = useForm({
    address: props.contact.address ?? '',
    email: props.contact.email ?? '',
    phone: props.contact.phone ?? '',
    map_pin: props.mapPin,
    social: {
        facebook: props.social.facebook ?? '',
        instagram: props.social.instagram ?? '',
        tiktok: props.social.tiktok ?? '',
        linkedin: props.social.linkedin ?? '',
    },
});

const save = (): void => {
    form.put(update.url(), { preserveScroll: true });
};
</script>

<template>
    <Head title="Contact details" />

    <div>
        <PortalPageHeader eyebrow="Admin · Website" title="Contact details">
            <p>
                CHICD's public contact details, shown in the website footer and
                on the Contact Us page, where the map points, and CHICD's social
                media pages. Leave a detail empty to hide it.
            </p>
        </PortalPageHeader>

        <div class="portal-container py-8 sm:py-10">
            <PortalPanel title="Contact details" :icon="Contact">
                <form class="grid max-w-2xl gap-6" @submit.prevent="save">
                    <AdminField
                        id="contact-address"
                        label="Office address"
                        hint="The full official address. Each line here is a line on the website."
                        :error="form.errors.address"
                    >
                        <textarea
                            id="contact-address"
                            v-model="form.address"
                            rows="4"
                            maxlength="500"
                            class="portal-input resize-y"
                        />
                    </AdminField>
                    <AdminField
                        id="contact-email"
                        label="Email address"
                        :error="form.errors.email"
                    >
                        <input
                            id="contact-email"
                            v-model="form.email"
                            type="email"
                            maxlength="150"
                            class="portal-input"
                        />
                    </AdminField>
                    <AdminField
                        id="contact-phone"
                        label="Phone number"
                        note="(optional)"
                        :error="form.errors.phone"
                    >
                        <input
                            id="contact-phone"
                            v-model="form.phone"
                            type="tel"
                            maxlength="40"
                            class="portal-input"
                        />
                    </AdminField>
                    <AdminField
                        id="contact-map-pin"
                        label="Map pin for the office entrance"
                        hint="The Contact page map points here, and its Get directions button takes visitors here. In Google Maps, right-click (or press and hold on a phone) exactly on the entrance, then copy the two numbers shown. Leave it empty and the map searches for the address instead."
                        :error="form.errors.map_pin"
                    >
                        <input
                            id="contact-map-pin"
                            v-model="form.map_pin"
                            type="text"
                            inputmode="decimal"
                            maxlength="60"
                            placeholder="For example 5.0377, 7.9128"
                            class="portal-input"
                            :aria-invalid="!!form.errors.map_pin"
                        />
                    </AdminField>
                    <AdminField
                        v-for="network in networks"
                        :id="`social-${network.key}`"
                        :key="network.key"
                        :label="`${network.label} page`"
                        note="(optional)"
                        :error="form.errors[`social.${network.key}`]"
                    >
                        <input
                            :id="`social-${network.key}`"
                            v-model="form.social[network.key]"
                            type="url"
                            maxlength="300"
                            placeholder="https://"
                            class="portal-input"
                        />
                    </AdminField>
                    <div>
                        <SiteButton type="submit" :disabled="form.processing">
                            <Spinner v-if="form.processing" />
                            Save contact details
                        </SiteButton>
                    </div>
                </form>
            </PortalPanel>
        </div>
    </div>
</template>
