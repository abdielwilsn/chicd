<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Download, Mails, Plus, Users } from '@lucide/vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalEmptyState from '@/components/staff/PortalEmptyState.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import StatusBadge from '@/components/staff/StatusBadge.vue';
import {
    destroy as destroySubscriber,
    exportMethod,
} from '@/routes/admin/newsletter-subscribers';
import { create, edit, index, retry } from '@/routes/admin/newsletters';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Newsletter', href: index() }],
    },
});

type SentNewsletter = {
    id: number;
    subject: string;
    /** Null while it is a draft. */
    sent_on: string | null;
    sent_by: string | null;
    delivered: number;
    failed: number;
    pending: number;
};

type Subscriber = { id: number; email: string; joined_on: string };

defineProps<{
    newsletters: SentNewsletter[];
    subscribers: Subscriber[];
    subscriberCount: number;
    pagination: { previousUrl: string | null; nextUrl: string | null };
    /** Whether a mail service for newsletters is set up. */
    canSend: boolean;
}>();

const sendAgain = (newsletter: SentNewsletter): void => {
    router.post(retry.url(newsletter.id), {}, { preserveScroll: true });
};

const removeSubscriber = (subscriber: Subscriber): void => {
    if (window.confirm(`Remove ${subscriber.email} from the newsletter?`)) {
        router.delete(destroySubscriber.url(subscriber.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Newsletter" />

    <div>
        <PortalPageHeader eyebrow="Admin · Website" title="Newsletter">
            <p>
                Write to the people who subscribed on the website. Every email
                has a link to unsubscribe.
            </p>
            <template #actions>
                <SiteButton :href="create.url()" variant="donate">
                    <Plus />
                    Write a newsletter
                </SiteButton>
            </template>
        </PortalPageHeader>

        <div class="portal-container space-y-10 py-8 sm:py-10">
            <PortalEmptyState
                v-if="!canSend"
                :icon="Mails"
                title="Sending is not set up yet"
            >
                You can write drafts and download the subscribers now. To send
                from here, ask your developer to connect a mail service that
                allows newsletters.
            </PortalEmptyState>

            <ul
                v-if="newsletters.length"
                class="divide-y divide-border border-y border-border bg-card"
            >
                <li
                    v-for="newsletter in newsletters"
                    :key="newsletter.id"
                    class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-4"
                >
                    <div class="min-w-0 flex-1">
                        <Link
                            v-if="!newsletter.sent_on"
                            :href="edit.url(newsletter.id)"
                            class="font-heading font-bold underline"
                            >{{ newsletter.subject }}</Link
                        >
                        <span v-else class="font-heading font-bold">{{
                            newsletter.subject
                        }}</span>
                        <span
                            v-if="newsletter.sent_on"
                            class="block text-[0.95rem] text-muted-foreground"
                        >
                            {{ newsletter.sent_on
                            }}<template v-if="newsletter.sent_by">
                                by {{ newsletter.sent_by }}</template
                            >
                            · sent to {{ newsletter.delivered
                            }}<template v-if="newsletter.pending"
                                >, {{ newsletter.pending }} waiting</template
                            ><template v-if="newsletter.failed"
                                >, {{ newsletter.failed }} failed</template
                            >
                        </span>
                    </div>
                    <button
                        v-if="newsletter.failed && canSend"
                        type="button"
                        class="font-semibold underline"
                        @click="sendAgain(newsletter)"
                    >
                        Send again to those that failed
                    </button>
                    <StatusBadge
                        :status="
                            newsletter.sent_on && !newsletter.pending
                                ? 'approved'
                                : 'pending'
                        "
                        :label="
                            !newsletter.sent_on
                                ? 'Draft'
                                : newsletter.pending
                                  ? 'Sending'
                                  : 'Sent'
                        "
                    />
                </li>
            </ul>

            <PortalPanel title="Subscribers" :icon="Users">
                <template #description>
                    {{ subscriberCount }}
                    {{ subscriberCount === 1 ? 'person is' : 'people are' }}
                    subscribed. Remove someone here if they ask you to.
                </template>
                <a
                    v-if="subscriberCount"
                    :href="exportMethod.url()"
                    class="inline-flex items-center gap-2 font-semibold underline"
                >
                    <Download class="size-4" /> Download the list (CSV)
                </a>
                <ul
                    v-if="subscribers.length"
                    class="mt-4 divide-y divide-border border-y border-border"
                >
                    <li
                        v-for="subscriber in subscribers"
                        :key="subscriber.id"
                        class="flex flex-wrap items-center gap-x-4 py-2.5"
                    >
                        <span class="min-w-0 break-words">{{
                            subscriber.email
                        }}</span>
                        <span class="text-[0.95rem] text-muted-foreground">{{
                            subscriber.joined_on
                        }}</span>
                        <button
                            type="button"
                            class="ml-auto font-semibold text-destructive hover:underline"
                            @click="removeSubscriber(subscriber)"
                        >
                            Remove<span class="sr-only">
                                {{ subscriber.email }}</span
                            >
                        </button>
                    </li>
                </ul>
                <div
                    v-if="pagination.previousUrl || pagination.nextUrl"
                    class="mt-4 flex gap-6 font-semibold underline"
                >
                    <Link
                        v-if="pagination.previousUrl"
                        :href="pagination.previousUrl"
                        >Newer</Link
                    >
                    <Link v-if="pagination.nextUrl" :href="pagination.nextUrl"
                        >Older</Link
                    >
                </div>
            </PortalPanel>
        </div>
    </div>
</template>
