<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Download, History, X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import AdminField from '@/components/admin/AdminField.vue';
import ColleaguePicker from '@/components/admin/ColleaguePicker.vue';
import { siteButtonVariants } from '@/components/site/siteButtonVariants';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import RequestDetails from '@/components/staff/RequestDetails.vue';
import RequestTimeline from '@/components/staff/RequestTimeline.vue';
import StatusBadge from '@/components/staff/StatusBadge.vue';
import { Spinner } from '@/components/ui/spinner';
import { decision } from '@/routes/leave';
import { decide, index, recommend } from '@/routes/reviews';
import { store as storeComment } from '@/routes/reviews/comments';
import type {
    Colleague,
    LeaveRequest,
    TimelineEntry,
    VisibilityOption,
} from '@/types';

type Action = 'decide' | 'recommend' | 'clarify' | 'comment';

const props = defineProps<{
    leaveRequest: LeaveRequest & {
        staff_line_manager: string | null;
        staff_supervisor: string | null;
    };
    timeline: TimelineEntry[];
    abilities: {
        recommend: boolean;
        decide: boolean;
        comment: boolean;
        isWithMe: boolean;
        hasRecommendingOfficer: boolean;
    };
    /** Officers the request can be sent to or addressed to. */
    officers: Colleague[];
    visibilities: VisibilityOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Requests to review', href: index() },
            { title: 'Request', href: '#' },
        ],
    },
});

const isPending = computed(() => props.leaveRequest.status === 'pending');

const actions = computed(() =>
    (
        [
            {
                value: 'decide',
                label: 'Approve or decline',
                shown: isPending.value && props.abilities.decide,
            },
            {
                value: 'recommend',
                label: 'Recommend',
                shown: isPending.value && props.abilities.recommend,
            },
            {
                value: 'clarify',
                label: 'Request clarification',
                shown: props.abilities.comment,
            },
            {
                value: 'comment',
                label: 'Comment',
                shown: props.abilities.comment,
            },
        ] as { value: Action; label: string; shown: boolean }[]
    ).filter((action) => action.shown),
);

const action = ref<Action | null>(actions.value[0]?.value ?? null);

/* Approve or decline. */

const decideForm = useForm({
    status: 'approved' as 'approved' | 'declined',
    note: '',
});

const submitDecision = (): void => {
    decideForm.post(decide.url(props.leaveRequest.id), {
        preserveScroll: true,
        onSuccess: () => decideForm.reset(),
    });
};

/* Recommend and forward. */

const recommendForm = useForm({
    recommendation: 'recommended_approval' as
        | 'recommended_approval'
        | 'recommended_rejection',
    officer_id: null as number | null,
    note: '',
    note_visibility: 'all' as 'all' | 'reviewers',
});

const submitRecommendation = (): void => {
    recommendForm.post(recommend.url(props.leaveRequest.id), {
        preserveScroll: true,
    });
};

/* Clarification requests and comments share one form. */

const commentForm = useForm({
    body: '',
    visibility: 'all',
    recipient_ids: [] as number[],
    allows_replies: true,
    response_required: false,
    is_clarification: false,
});

const clarificationVisibilities = computed(() =>
    props.visibilities.filter(
        (visibility) =>
            visibility.value === 'applicant' ||
            visibility.value === 'selected' ||
            (visibility.value === 'recommender' &&
                props.abilities.hasRecommendingOfficer),
    ),
);

const commentVisibilities = computed(() =>
    props.visibilities.filter(
        (visibility) =>
            visibility.value !== 'recommender' ||
            props.abilities.hasRecommendingOfficer,
    ),
);

const visibilityOptions = computed(() =>
    commentForm.is_clarification
        ? clarificationVisibilities.value
        : commentVisibilities.value,
);

const selectedVisibility = computed(() =>
    props.visibilities.find(
        (visibility) => visibility.value === commentForm.visibility,
    ),
);

watch(action, (current) => {
    commentForm.clearErrors();
    commentForm.is_clarification = current === 'clarify';
    commentForm.visibility = current === 'clarify' ? 'applicant' : 'all';
    commentForm.response_required = current === 'clarify';
    commentForm.allows_replies = true;
    commentForm.recipient_ids = [];
});

if (action.value === 'clarify') {
    commentForm.is_clarification = true;
    commentForm.visibility = 'applicant';
    commentForm.response_required = true;
}

const recipientToAdd = ref<number | null>(null);

const recipients = computed(() =>
    commentForm.recipient_ids
        .map((id) => props.officers.find((officer) => officer.id === id))
        .filter((officer): officer is Colleague => !!officer),
);

const addRecipient = (id: number | null): void => {
    if (id !== null && !commentForm.recipient_ids.includes(id)) {
        commentForm.recipient_ids = [...commentForm.recipient_ids, id];
    }

    recipientToAdd.value = null;
};

const removeRecipient = (id: number): void => {
    commentForm.recipient_ids = commentForm.recipient_ids.filter(
        (recipientId) => recipientId !== id,
    );
};

const submitComment = (): void => {
    commentForm
        .transform((data) => ({
            ...data,
            recipient_ids:
                data.visibility === 'selected' ? data.recipient_ids : [],
            response_required:
                !!selectedVisibility.value?.isAddressed &&
                data.allows_replies &&
                data.response_required,
        }))
        .post(storeComment.url(props.leaveRequest.id), {
            preserveScroll: true,
            onSuccess: () => {
                commentForm.reset('body', 'recipient_ids');
            },
        });
};
</script>

<template>
    <Head :title="`Request ${leaveRequest.reference}`" />

    <div>
        <PortalPageHeader
            :eyebrow="`${leaveRequest.category_label} · ${leaveRequest.reference}`"
            :title="leaveRequest.staff_name ?? 'Request'"
        >
            <p>{{ leaveRequest.type_label }} · {{ leaveRequest.dates }}</p>
            <template #actions>
                <a
                    v-if="leaveRequest.decided_at"
                    :href="decision.url(leaveRequest.id)"
                    :class="
                        siteButtonVariants({
                            variant: 'outline',
                            size: 'sm',
                        })
                    "
                >
                    <Download />
                    Decision record (PDF)
                </a>
            </template>
        </PortalPageHeader>

        <div class="portal-container space-y-8 py-8 sm:py-10">
            <div class="flex flex-wrap items-center gap-3">
                <StatusBadge
                    :status="leaveRequest.status"
                    :label="leaveRequest.status_label"
                />
                <span
                    v-if="isPending && leaveRequest.current_officer"
                    class="text-muted-foreground"
                >
                    {{
                        abilities.isWithMe
                            ? 'With you'
                            : `With ${leaveRequest.current_officer}`
                    }}
                </span>
            </div>

            <RequestDetails :leave-request="leaveRequest" show-applicant />

            <PortalPanel v-if="actions.length" title="Your action">
                <div
                    class="mb-6 flex flex-wrap gap-2"
                    role="tablist"
                    aria-label="Action"
                >
                    <button
                        v-for="option in actions"
                        :key="option.value"
                        type="button"
                        role="tab"
                        :aria-selected="action === option.value"
                        class="border px-4 py-2 font-semibold"
                        :class="
                            action === option.value
                                ? 'border-brand-600 bg-brand-50 dark:bg-brand-900/40'
                                : 'border-border hover:bg-secondary'
                        "
                        @click="action = option.value"
                    >
                        {{ option.label }}
                    </button>
                </div>

                <form
                    v-if="action === 'decide'"
                    class="space-y-5"
                    @submit.prevent="submitDecision"
                >
                    <fieldset class="flex flex-wrap gap-6">
                        <legend class="sr-only">Decision</legend>
                        <label class="flex items-center gap-2">
                            <input
                                v-model="decideForm.status"
                                type="radio"
                                value="approved"
                            />
                            Approve
                        </label>
                        <label class="flex items-center gap-2">
                            <input
                                v-model="decideForm.status"
                                type="radio"
                                value="declined"
                            />
                            Decline
                        </label>
                    </fieldset>
                    <AdminField
                        id="decision-note"
                        label="Note to the staff member"
                        :note="
                            decideForm.status === 'approved'
                                ? '(optional)'
                                : undefined
                        "
                        hint="Recorded on the decision and shown to the staff member."
                        :error="decideForm.errors.note"
                    >
                        <textarea
                            id="decision-note"
                            v-model="decideForm.note"
                            rows="3"
                            :required="decideForm.status === 'declined'"
                            class="portal-input resize-y"
                        />
                    </AdminField>
                    <SiteButton type="submit" :disabled="decideForm.processing">
                        <Spinner v-if="decideForm.processing" />
                        {{
                            decideForm.status === 'approved'
                                ? 'Approve request'
                                : 'Decline request'
                        }}
                    </SiteButton>
                </form>

                <form
                    v-else-if="action === 'recommend'"
                    class="space-y-5"
                    @submit.prevent="submitRecommendation"
                >
                    <fieldset class="flex flex-wrap gap-6">
                        <legend class="sr-only">Recommendation</legend>
                        <label class="flex items-center gap-2">
                            <input
                                v-model="recommendForm.recommendation"
                                type="radio"
                                value="recommended_approval"
                            />
                            Recommend for approval
                        </label>
                        <label class="flex items-center gap-2">
                            <input
                                v-model="recommendForm.recommendation"
                                type="radio"
                                value="recommended_rejection"
                            />
                            Recommend for rejection
                        </label>
                    </fieldset>
                    <AdminField
                        id="recommend-officer"
                        label="Send to"
                        hint="The officer who reviews the request next. Search by name or staff ID."
                        :error="recommendForm.errors.officer_id"
                    >
                        <ColleaguePicker
                            id="recommend-officer"
                            v-model="recommendForm.officer_id"
                            :colleagues="officers"
                            :invalid="!!recommendForm.errors.officer_id"
                        />
                    </AdminField>
                    <AdminField
                        id="recommend-note"
                        label="Note"
                        :note="
                            recommendForm.recommendation ===
                            'recommended_approval'
                                ? '(optional)'
                                : undefined
                        "
                        :error="recommendForm.errors.note"
                    >
                        <textarea
                            id="recommend-note"
                            v-model="recommendForm.note"
                            rows="3"
                            :required="
                                recommendForm.recommendation ===
                                'recommended_rejection'
                            "
                            class="portal-input resize-y"
                        />
                    </AdminField>
                    <fieldset class="space-y-2">
                        <legend class="portal-label-text">
                            Who can read the note
                        </legend>
                        <label class="flex items-center gap-2">
                            <input
                                v-model="recommendForm.note_visibility"
                                type="radio"
                                value="all"
                            />
                            All parties, including the staff member
                        </label>
                        <label class="flex items-center gap-2">
                            <input
                                v-model="recommendForm.note_visibility"
                                type="radio"
                                value="reviewers"
                            />
                            Reviewing officers only
                        </label>
                    </fieldset>
                    <SiteButton
                        type="submit"
                        :disabled="recommendForm.processing"
                    >
                        <Spinner v-if="recommendForm.processing" />
                        Send recommendation
                    </SiteButton>
                </form>

                <form v-else class="space-y-5" @submit.prevent="submitComment">
                    <AdminField
                        id="comment-body"
                        :label="
                            commentForm.is_clarification
                                ? 'What needs clarifying'
                                : 'Comment'
                        "
                        :error="commentForm.errors.body"
                    >
                        <textarea
                            id="comment-body"
                            v-model="commentForm.body"
                            rows="4"
                            required
                            class="portal-input resize-y"
                        />
                    </AdminField>

                    <fieldset class="space-y-2">
                        <legend class="portal-label-text">
                            {{
                                commentForm.is_clarification
                                    ? 'Ask'
                                    : 'Who can see it'
                            }}
                        </legend>
                        <label
                            v-for="visibility in visibilityOptions"
                            :key="visibility.value"
                            class="flex items-start gap-2"
                        >
                            <input
                                v-model="commentForm.visibility"
                                type="radio"
                                :value="visibility.value"
                                class="mt-1.5"
                            />
                            <span>
                                <span class="font-semibold">{{
                                    visibility.label
                                }}</span>
                                <span
                                    class="block text-[0.9rem] text-muted-foreground"
                                    >{{ visibility.description }}</span
                                >
                            </span>
                        </label>
                        <p
                            v-if="commentForm.errors.visibility"
                            class="text-sm text-destructive"
                        >
                            {{ commentForm.errors.visibility }}
                        </p>
                    </fieldset>

                    <div
                        v-if="commentForm.visibility === 'selected'"
                        class="space-y-3"
                    >
                        <AdminField
                            id="comment-recipients"
                            label="Officers"
                            :error="commentForm.errors.recipient_ids"
                        >
                            <ColleaguePicker
                                id="comment-recipients"
                                :model-value="recipientToAdd"
                                :colleagues="officers"
                                :exclude="commentForm.recipient_ids"
                                @update:model-value="addRecipient"
                            />
                        </AdminField>
                        <ul
                            v-if="recipients.length"
                            class="flex flex-wrap gap-2"
                        >
                            <li
                                v-for="officer in recipients"
                                :key="officer.id"
                                class="inline-flex items-center gap-1 rounded-full bg-secondary px-3 py-1 text-[0.95rem]"
                            >
                                {{ officer.name }}
                                <button
                                    type="button"
                                    class="rounded-full p-0.5 hover:bg-background"
                                    :aria-label="`Remove ${officer.name}`"
                                    @click="removeRecipient(officer.id)"
                                >
                                    <X class="size-3.5" />
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="space-y-2">
                        <label class="flex items-center gap-2">
                            <input
                                v-model="commentForm.allows_replies"
                                type="checkbox"
                            />
                            Allow replies
                        </label>
                        <label
                            v-if="
                                selectedVisibility?.isAddressed &&
                                commentForm.allows_replies
                            "
                            class="flex items-center gap-2"
                        >
                            <input
                                v-model="commentForm.response_required"
                                type="checkbox"
                            />
                            A response is required
                        </label>
                    </div>

                    <SiteButton
                        type="submit"
                        :disabled="commentForm.processing"
                    >
                        <Spinner v-if="commentForm.processing" />
                        {{
                            commentForm.is_clarification
                                ? 'Request clarification'
                                : 'Add comment'
                        }}
                    </SiteButton>
                </form>
            </PortalPanel>

            <PortalPanel title="History" :icon="History">
                <RequestTimeline
                    :request-id="leaveRequest.id"
                    :entries="timeline"
                />
            </PortalPanel>
        </div>
    </div>
</template>
