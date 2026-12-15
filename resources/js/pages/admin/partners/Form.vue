<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import AdminField from '@/components/admin/AdminField.vue';
import AdminFormActions from '@/components/admin/AdminFormActions.vue';
import AdminImageField from '@/components/admin/AdminImageField.vue';
import AdminPublishedField from '@/components/admin/AdminPublishedField.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import { submitAdminForm } from '@/lib/adminForm';
import { index, store, update } from '@/routes/admin/partners';
import type { AdminPartner } from '@/types';

const props = defineProps<{
    partner: AdminPartner | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Partners', href: index() },
            { title: 'Partner', href: '#' },
        ],
    },
});

const isNew = computed(() => props.partner === null);

const form = useForm({
    name: props.partner?.name ?? '',
    logo: null as File | null,
    remove_logo: false,
    website_url: props.partner?.website_url ?? '',
    sort_order: props.partner?.sort_order ?? 0,
    is_published: props.partner?.is_published ?? true,
});

function submit(): void {
    submitAdminForm(
        form,
        store.url(),
        props.partner ? update.url(props.partner.id) : null,
    );
}
</script>

<template>
    <Head :title="isNew ? 'Add a partner' : `Edit ${partner?.name}`" />

    <div>
        <PortalPageHeader
            eyebrow="Admin · Partners"
            :title="isNew ? 'Add a partner' : 'Edit partner'"
        />

        <div class="portal-container py-8 sm:py-10">
            <PortalPanel>
                <form class="grid max-w-3xl gap-6" @submit.prevent="submit">
                    <AdminField
                        id="name"
                        label="Partner's name"
                        :error="form.errors.name"
                    >
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            maxlength="150"
                            class="portal-input"
                            :aria-invalid="!!form.errors.name"
                        />
                    </AdminField>

                    <AdminImageField
                        id="logo"
                        v-model="form.logo"
                        v-model:remove="form.remove_logo"
                        label="Logo"
                        note="(JPG, PNG or WebP, up to 2 MB). A logo on a white or transparent background looks best. Without one, the name is shown."
                        :current-url="partner?.logo_url"
                        removable
                        :error="form.errors.logo"
                    />

                    <div class="grid gap-6 sm:grid-cols-[minmax(0,1fr)_10rem]">
                        <AdminField
                            id="website_url"
                            label="Website"
                            note="(optional). The logo links to it."
                            :error="form.errors.website_url"
                        >
                            <input
                                id="website_url"
                                v-model="form.website_url"
                                type="url"
                                maxlength="255"
                                placeholder="https://"
                                class="portal-input"
                                :aria-invalid="!!form.errors.website_url"
                            />
                        </AdminField>
                        <AdminField
                            id="sort_order"
                            label="Display order"
                            :error="form.errors.sort_order"
                        >
                            <input
                                id="sort_order"
                                v-model.number="form.sort_order"
                                type="number"
                                min="0"
                                max="999"
                                class="portal-input"
                            />
                        </AdminField>
                    </div>
                    <p class="-mt-4 text-[0.95rem] text-muted-foreground">
                        Lower numbers are shown first; partners with the same
                        number are listed alphabetically.
                    </p>

                    <AdminPublishedField
                        v-model="form.is_published"
                        description="Untick to hide this partner from the website without deleting it."
                    />

                    <AdminFormActions
                        :submit-label="isNew ? 'Add partner' : 'Save changes'"
                        :cancel-href="index.url()"
                        :processing="form.processing"
                        :progress="form.progress"
                    />
                </form>
            </PortalPanel>
        </div>
    </div>
</template>
