<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Lock, MessageSquareReply } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import { store as storeReply } from '@/routes/requests/replies';
import type { TimelineEntry } from '@/types';

const props = defineProps<{
    requestId: number;
    entries: TimelineEntry[];
}>();

/** The entry being replied to, if any. */
const replyingTo = ref<number | null>(null);

const replyForm = useForm({ body: '' });

const startReply = (entry: TimelineEntry): void => {
    replyingTo.value = entry.id;
    replyForm.reset();
    replyForm.clearErrors();
};

const sendReply = (entry: TimelineEntry): void => {
    replyForm.post(
        storeReply.url({
            leaveRequest: props.requestId,
            requestEvent: entry.id,
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                replyingTo.value = null;
                replyForm.reset();
            },
        },
    );
};

const isStep = (entry: TimelineEntry): boolean =>
    [
        'submitted',
        'reviewed',
        'recommended_approval',
        'recommended_rejection',
        'approved',
        'declined',
        'cancelled',
    ].includes(entry.action);
</script>

<!--
    A request's history as the signed-in user may see it. The server leaves
    out what they may not read, so this only shows what it is sent.
-->
<template>
    <ol v-if="entries.length" class="space-y-4">
        <li
            v-for="entry in entries"
            :key="entry.id"
            class="border-l-4 bg-card px-4 py-3 ring-1 ring-border"
            :class="
                entry.awaitingMyResponse
                    ? 'border-sun-400'
                    : isStep(entry)
                      ? 'border-brand-600'
                      : 'border-border'
            "
        >
            <div class="flex flex-wrap items-baseline gap-x-2 gap-y-1">
                <span class="font-heading font-bold">{{ entry.label }}</span>
                <span>by {{ entry.author }}</span>
                <span v-if="entry.forwardedTo" class="text-muted-foreground"
                    >→ sent to {{ entry.forwardedTo }}</span
                >
                <span
                    class="ml-auto text-[0.9rem] text-muted-foreground tabular-nums"
                    >{{ entry.at }}</span
                >
            </div>

            <p
                v-if="entry.body"
                class="mt-2 text-[0.98rem] leading-relaxed whitespace-pre-line"
            >
                {{ entry.body }}
            </p>
            <p
                v-else-if="entry.isRestricted"
                class="mt-2 flex items-center gap-1.5 text-[0.9rem] text-muted-foreground"
            >
                <Lock class="size-3.5" />
                The note is for reviewing officers only.
            </p>

            <p
                v-if="entry.visibility"
                class="mt-2 text-[0.85rem] text-muted-foreground"
            >
                Visible to: {{ entry.visibility
                }}<template v-if="entry.recipients.length">
                    ({{ entry.recipients.join(', ') }})</template
                >
                <template v-if="entry.responseRequired">
                    · response required<template v-if="entry.respondedAt">
                        (answered {{ entry.respondedAt }})</template
                    ></template
                >
            </p>
            <p
                v-if="entry.awaitingMyResponse"
                class="mt-2 font-semibold text-sun-700 dark:text-sun-300"
            >
                Your response is needed.
            </p>

            <ul
                v-if="entry.replies.length"
                class="mt-3 space-y-2 border-l-2 border-border pl-4"
            >
                <li v-for="reply in entry.replies" :key="reply.id">
                    <div class="flex flex-wrap items-baseline gap-x-2">
                        <span class="font-semibold">{{ reply.author }}</span>
                        <span class="text-[0.85rem] text-muted-foreground">{{
                            reply.at
                        }}</span>
                    </div>
                    <p class="text-[0.95rem] whitespace-pre-line">
                        {{ reply.body }}
                    </p>
                </li>
            </ul>

            <template v-if="entry.canReply">
                <form
                    v-if="replyingTo === entry.id"
                    class="mt-3 space-y-2"
                    @submit.prevent="sendReply(entry)"
                >
                    <label :for="`reply-${entry.id}`" class="sr-only"
                        >Your reply</label
                    >
                    <textarea
                        :id="`reply-${entry.id}`"
                        v-model="replyForm.body"
                        rows="3"
                        required
                        class="portal-input resize-y"
                    />
                    <InputError :message="replyForm.errors.body" />
                    <div class="flex gap-2">
                        <SiteButton
                            type="submit"
                            size="sm"
                            :disabled="replyForm.processing"
                        >
                            Send reply
                        </SiteButton>
                        <SiteButton
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="replyingTo = null"
                        >
                            Cancel
                        </SiteButton>
                    </div>
                </form>
                <SiteButton
                    v-else
                    type="button"
                    variant="link"
                    class="mt-2"
                    @click="startReply(entry)"
                >
                    <MessageSquareReply />
                    Reply
                </SiteButton>
            </template>
        </li>
    </ol>
    <p v-else class="text-muted-foreground">No history yet.</p>
</template>
