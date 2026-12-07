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

const props = defineProps<{
    contact: {
        address: string | null;
        email: string | null;
        phone: string | null;
    };
}>();

const form = useForm({
    address: props.contact.address ?? '',
    email: props.contact.email ?? '',
    phone: props.contact.phone ?? '',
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
                on the Contact Us page. Leave a detail empty to hide it.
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
