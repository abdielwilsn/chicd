<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Handshake, Plus } from '@lucide/vue';
import AdminRowActions from '@/components/admin/AdminRowActions.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalEmptyState from '@/components/staff/PortalEmptyState.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import StatusBadge from '@/components/staff/StatusBadge.vue';
import getInvolved from '@/routes/get-involved';
import { create, destroy, edit, index } from '@/routes/admin/partners';
import type { AdminPartner } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Partners', href: index() }],
    },
});

defineProps<{
    partners: AdminPartner[];
}>();
</script>

<template>
    <Head title="Partners" />

    <div>
        <PortalPageHeader eyebrow="Admin · Website" title="Partners">
            <p>
                The organisations shown under "Our Partners" on the home page
                and the
                <a
                    :href="getInvolved.partnerships.url()"
                    target="_blank"
                    rel="noopener"
                    class="font-semibold underline"
                    >Partnerships page</a
                >. The section appears once at least one partner is published.
            </p>
            <template #actions>
                <SiteButton :href="create.url()" variant="donate">
                    <Plus />
                    Add a partner
                </SiteButton>
            </template>
        </PortalPageHeader>

        <div class="portal-container py-8 sm:py-10">
            <div
                v-if="partners.length"
                class="overflow-x-auto border-y border-border bg-card"
            >
                <table class="w-full min-w-[40rem] text-left">
                    <thead
                        class="bg-secondary font-display text-[0.85rem] font-bold tracking-[0.1em] uppercase"
                    >
                        <tr>
                            <th class="px-4 py-3">Partner</th>
                            <th class="px-4 py-3">Order</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">
                                <span class="sr-only">Actions</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="partner in partners" :key="partner.id">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-4">
                                    <span
                                        class="flex h-12 w-20 shrink-0 items-center justify-center bg-white p-1 ring-1 ring-border"
                                    >
                                        <img
                                            v-if="partner.logo_url"
                                            :src="partner.logo_url"
                                            alt=""
                                            class="max-h-full max-w-full object-contain"
                                        />
                                        <span
                                            v-else
                                            class="text-[0.8rem] text-muted-foreground"
                                            >No logo</span
                                        >
                                    </span>
                                    <div class="min-w-0">
                                        <span class="font-heading font-bold">{{
                                            partner.name
                                        }}</span>
                                        <a
                                            v-if="partner.website_url"
                                            :href="partner.website_url"
                                            target="_blank"
                                            rel="noopener"
                                            class="block truncate text-[0.9rem] text-muted-foreground underline"
                                            >{{ partner.website_url }}</a
                                        >
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">{{ partner.sort_order }}</td>
                            <td class="px-4 py-3">
                                <StatusBadge
                                    :status="
                                        partner.is_published
                                            ? 'approved'
                                            : 'pending'
                                    "
                                    :label="
                                        partner.is_published
                                            ? 'Published'
                                            : 'Draft'
                                    "
                                />
                            </td>
                            <td class="px-4 py-3">
                                <AdminRowActions
                                    :edit-href="edit.url(partner.id)"
                                    :destroy-url="destroy.url(partner.id)"
                                    content-type="partners"
                                    :content-id="partner.id"
                                    :is-published="partner.is_published"
                                    :confirm-message="`Remove ${partner.name} from Our Partners?`"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <PortalEmptyState v-else :icon="Handshake" title="No partners yet">
                Add the organisations CHICD works with, with their logos, to
                show them on the website.
            </PortalEmptyState>
        </div>
    </div>
</template>
