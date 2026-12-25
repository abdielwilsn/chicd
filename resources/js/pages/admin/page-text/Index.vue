<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import { edit, index } from '@/routes/admin/page-text';
import type { EditablePage } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Page text', href: index() }],
    },
});

defineProps<{ pages: EditablePage[] }>();
</script>

<template>
    <Head title="Page text" />

    <div>
        <PortalPageHeader eyebrow="Admin · Website" title="Page text">
            <p>
                The wording of the website's main pages. Choose a page to change
                what it says. The layout, buttons and photographs stay as they
                are.
            </p>
        </PortalPageHeader>

        <div class="portal-container py-8 sm:py-10">
            <ul class="divide-y divide-border border-y border-border bg-card">
                <li v-for="page in pages" :key="page.key">
                    <Link
                        :href="edit.url(page.key)"
                        class="flex items-center gap-4 px-4 py-4 hover:bg-secondary"
                    >
                        <span class="flex-1">
                            <span class="block font-heading font-bold">{{
                                page.label
                            }}</span>
                            <span
                                v-if="page.note"
                                class="block text-[0.95rem] text-muted-foreground"
                                >{{ page.note }}</span
                            >
                        </span>
                        <span class="text-[0.95rem] text-muted-foreground">{{
                            page.isChanged ? 'Changed' : 'Original text'
                        }}</span>
                        <ChevronRight class="size-5 text-muted-foreground" />
                    </Link>
                </li>
            </ul>
        </div>
    </div>
</template>
