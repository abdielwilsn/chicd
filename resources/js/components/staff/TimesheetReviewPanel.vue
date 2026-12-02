<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { CornerUpLeft, FileCheck2, Send, TriangleAlert } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import DownloadLinks from '@/components/staff/DownloadLinks.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import StatusBadge from '@/components/staff/StatusBadge.vue';
import { Spinner } from '@/components/ui/spinner';
import type { TimesheetReviewStatus } from '@/types';

const props = defineProps<{
    timesheet: TimesheetReviewStatus & {
        approvalBlockers: string[];
        deadline: string;
    };
    /** The staff member's first name or full name, for the prompts. */
    staffName: string;
    downloads: { pdf: string; csv: string };
    /** Where each step is sent; a step left out is not offered. */
    actions: {
        return?: string;
        approve?: string;
        submit?: string;
        finalise?: string;
        reopen?: string;
    };
}>();

const returnForm = useForm({ note: '' });
const approveForm = useForm({});
const submitForm = useForm({});
const finaliseForm = useForm({});
const reopenForm = useForm({ reason: '' });

const returning = ref(false);
const reopening = ref(false);

const status = computed(() => props.timesheet.status);
const canApprove = computed(
    () =>
        !!props.actions.approve &&
        (status.value === 'pending' || status.value === 'returned'),
);

/** A refusal from the server, such as a step taken by someone else first. */
const stepErrors = computed(() =>
    [approveForm, submitForm, finaliseForm, returnForm]
        .map(
            (form) =>
                (form.errors as Partial<Record<'approval', string>>).approval,
        )
        .filter((error): error is string => !!error),
);

const options = { preserveScroll: true };

function returnTimesheet(): void {
    returnForm.post(props.actions.return!, {
        ...options,
        onSuccess: () => {
            returning.value = false;
            returnForm.reset();
        },
    });
}

function reopenTimesheet(): void {
    reopenForm.delete(props.actions.reopen!, {
        ...options,
        onSuccess: () => {
            reopening.value = false;
            reopenForm.reset();
        },
    });
}
</script>

<template>
    <PortalPanel title="Review">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center gap-3">
                <StatusBadge
                    :status="timesheet.status"
                    :label="timesheet.label"
                />
                <span class="text-muted-foreground">
                    <template v-if="status === 'finalised'">
                        Finalised by
                        {{ timesheet.finalisedBy ?? 'an admin' }} on
                        {{ timesheet.finalisedAt }}
                    </template>
                    <template v-else-if="status === 'submitted'">
                        Submitted by
                        {{ timesheet.submittedBy ?? 'the reviewing officer' }}
                        on {{ timesheet.submittedAt }}
                    </template>
                    <template v-else-if="status === 'approved'">
                        Approved by
                        {{ timesheet.approvedBy ?? 'an officer' }} on
                        {{ timesheet.approvedAt }}
                    </template>
                    <template v-else-if="status === 'returned'">
                        Returned by
                        {{ timesheet.returnedBy ?? 'an officer' }} on
                        {{ timesheet.returnedAt }}
                    </template>
                    <template v-else>
                        To be submitted by {{ timesheet.deadline }}
                    </template>
                </span>
                <div class="ml-auto">
                    <DownloadLinks
                        :pdf-url="downloads.pdf"
                        :csv-url="downloads.csv"
                    />
                </div>
            </div>

            <ol
                class="flex flex-wrap gap-x-2 gap-y-1 text-[0.9rem] text-muted-foreground"
                aria-label="Review steps"
            >
                <li>1. Review</li>
                <li aria-hidden="true">→</li>
                <li>2. Approve (records lock)</li>
                <li aria-hidden="true">→</li>
                <li>3. Submit for finalising</li>
                <li aria-hidden="true">→</li>
                <li>4. Finalised for payroll</li>
            </ol>

            <p
                v-if="status === 'returned' && timesheet.returnNote"
                class="max-w-2xl border-l-4 border-destructive bg-secondary/60 px-3 py-2"
            >
                <span class="font-semibold">Returned with this note:</span>
                {{ timesheet.returnNote }}
                <span class="block text-[0.9rem] text-muted-foreground">
                    {{ staffName }} sends it back for review once the
                    corrections are made. You can also approve it directly.
                </span>
            </p>

            <template v-if="canApprove">
                <ul v-if="timesheet.approvalBlockers.length" class="space-y-1">
                    <li
                        v-for="blocker in timesheet.approvalBlockers"
                        :key="blocker"
                        class="flex items-center gap-2 text-sun-700 dark:text-sun-300"
                    >
                        <TriangleAlert class="size-4 shrink-0" />
                        {{ blocker }}
                    </li>
                </ul>
                <div class="flex flex-wrap gap-2">
                    <SiteButton
                        :disabled="
                            approveForm.processing ||
                            timesheet.approvalBlockers.length > 0
                        "
                        data-test="approve-timesheet"
                        @click="approveForm.post(actions.approve!, options)"
                    >
                        <Spinner v-if="approveForm.processing" />
                        Approve timesheet
                    </SiteButton>
                    <SiteButton
                        v-if="
                            actions.return && status === 'pending' && !returning
                        "
                        variant="outline"
                        @click="returning = true"
                    >
                        <CornerUpLeft />
                        Return for correction
                    </SiteButton>
                </div>
            </template>

            <form
                v-if="returning"
                class="max-w-xl space-y-3"
                @submit.prevent="returnTimesheet"
            >
                <label for="return-note" class="portal-label-text"
                    >What needs correcting?</label
                >
                <textarea
                    id="return-note"
                    v-model="returnForm.note"
                    rows="3"
                    maxlength="1000"
                    required
                    class="portal-input"
                />
                <p class="text-[0.9rem] text-muted-foreground">
                    {{ staffName }} sees this note and is emailed.
                </p>
                <InputError :message="returnForm.errors.note" />
                <div class="flex gap-2">
                    <SiteButton
                        type="submit"
                        size="sm"
                        :disabled="returnForm.processing"
                        >Return timesheet</SiteButton
                    >
                    <SiteButton
                        variant="link"
                        size="sm"
                        @click="returning = false"
                        >Cancel</SiteButton
                    >
                </div>
            </form>

            <div
                v-if="status === 'approved' && actions.submit"
                class="space-y-2"
            >
                <p class="text-muted-foreground">
                    The month's records are locked. Submit it so it can be
                    finalised for payroll.
                </p>
                <SiteButton
                    :disabled="submitForm.processing"
                    data-test="submit-timesheet"
                    @click="submitForm.post(actions.submit!, options)"
                >
                    <Spinner v-if="submitForm.processing" />
                    <Send />
                    Submit for finalising
                </SiteButton>
            </div>

            <div
                v-if="status === 'submitted' && actions.finalise"
                class="space-y-2"
            >
                <SiteButton
                    :disabled="finaliseForm.processing"
                    data-test="finalise-timesheet"
                    @click="finaliseForm.post(actions.finalise!, options)"
                >
                    <Spinner v-if="finaliseForm.processing" />
                    <FileCheck2 />
                    Finalise timesheet
                </SiteButton>
            </div>

            <InputError
                v-for="error in stepErrors"
                :key="error"
                :message="error"
            />

            <template v-if="timesheet.isLocked && actions.reopen">
                <p class="text-muted-foreground">
                    The month's records are locked. To correct them, reopen the
                    timesheet: it goes back to Pending review and the reason is
                    kept in the audit trail.
                </p>
                <SiteButton
                    v-if="!reopening"
                    variant="outline"
                    size="sm"
                    @click="reopening = true"
                    >Reopen for corrections</SiteButton
                >
                <form
                    v-else
                    class="max-w-xl space-y-3"
                    @submit.prevent="reopenTimesheet"
                >
                    <label for="reopen-reason" class="portal-label-text"
                        >Why is it being reopened?</label
                    >
                    <textarea
                        id="reopen-reason"
                        v-model="reopenForm.reason"
                        rows="2"
                        maxlength="1000"
                        class="portal-input"
                    />
                    <InputError :message="reopenForm.errors.reason" />
                    <div class="flex gap-2">
                        <SiteButton
                            type="submit"
                            size="sm"
                            :disabled="reopenForm.processing"
                            >Reopen</SiteButton
                        >
                        <SiteButton
                            variant="link"
                            size="sm"
                            @click="reopening = false"
                            >Cancel</SiteButton
                        >
                    </div>
                </form>
            </template>
        </div>
    </PortalPanel>
</template>
