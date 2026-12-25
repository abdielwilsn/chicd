<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminField from '@/components/admin/AdminField.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import {
    destroy,
    index,
    send,
    store,
    test,
    update,
} from '@/routes/admin/newsletters';

const props = defineProps<{
    newsletter: { id: number; subject: string; body: string } | null;
    canSend: boolean;
    subscriberCount: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Newsletter', href: index() },
            { title: 'Write', href: '#' },
        ],
    },
});

const form = useForm({
    subject: props.newsletter?.subject ?? '',
    body: props.newsletter?.body ?? '',
});

const save = (): void => {
    if (props.newsletter) {
        form.put(update.url(props.newsletter.id), {
            preserveScroll: true,
            onSuccess: () => form.defaults(),
        });
    } else {
        form.post(store.url());
    }
};

const sendTest = (id: number): void => {
    router.post(test.url(id), {}, { preserveScroll: true });
};

const sendToAll = (id: number): void => {
    if (
        window.confirm(
            `Send this newsletter to ${props.subscriberCount} subscriber(s)? It cannot be changed or stopped afterwards.`,
        )
    ) {
        router.post(send.url(id));
    }
};

const remove = (id: number): void => {
    if (window.confirm('Delete this draft?')) {
        router.delete(destroy.url(id));
    }
};
</script>

<template>
    <Head title="Write a newsletter" />

    <div>
        <PortalPageHeader
            eyebrow="Admin · Newsletter"
            :title="newsletter ? 'Edit newsletter' : 'Write a newsletter'"
        />

        <div class="portal-container space-y-8 py-8 sm:py-10">
            <PortalPanel>
                <form class="grid max-w-3xl gap-6" @submit.prevent="save">
                    <AdminField
                        id="subject"
                        label="Subject"
                        :error="form.errors.subject"
                    >
                        <input
                            id="subject"
                            v-model="form.subject"
                            type="text"
                            required
                            maxlength="150"
                            class="portal-input"
                        />
                    </AdminField>
                    <AdminField
                        id="body"
                        label="Message"
                        hint="Leave a blank line between paragraphs. Full web addresses become links."
                        :error="form.errors.body"
                    >
                        <textarea
                            id="body"
                            v-model="form.body"
                            required
                            rows="16"
                            maxlength="20000"
                            class="portal-input resize-y"
                        />
                    </AdminField>
                    <div class="flex flex-wrap items-center gap-3">
                        <SiteButton type="submit" :disabled="form.processing">
                            Save draft
                        </SiteButton>
                        <button
                            v-if="newsletter"
                            type="button"
                            class="ml-auto font-semibold text-destructive hover:underline"
                            @click="remove(newsletter.id)"
                        >
                            Delete draft
                        </button>
                    </div>
                </form>
            </PortalPanel>

            <PortalPanel v-if="newsletter" title="Send">
                <template #description>
                    <template v-if="!canSend">
                        Sending is not set up yet. Ask your developer to connect
                        a mail service that allows newsletters.
                    </template>
                    <template v-else-if="form.isDirty">
                        Save your changes before sending.
                    </template>
                    <template v-else>
                        Send yourself a test first, then send it to everyone
                        subscribed ({{ subscriberCount }}).
                    </template>
                </template>
                <div class="flex flex-wrap gap-3">
                    <SiteButton
                        variant="outline"
                        :disabled="!canSend || form.isDirty"
                        @click="sendTest(newsletter.id)"
                    >
                        Send me a test
                    </SiteButton>
                    <SiteButton
                        :disabled="!canSend || form.isDirty || !subscriberCount"
                        @click="sendToAll(newsletter.id)"
                    >
                        Send to subscribers
                    </SiteButton>
                </div>
            </PortalPanel>
        </div>
    </div>
</template>
