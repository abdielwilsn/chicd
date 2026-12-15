<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { CheckCheck, MapPinCheck, MapPinX } from '@lucide/vue';
import { reactive } from 'vue';
import InputError from '@/components/InputError.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import CapturedLocation from '@/components/staff/CapturedLocation.vue';
import PortalEmptyState from '@/components/staff/PortalEmptyState.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import { formatMinutes } from '@/lib/duration';
import { index, update } from '@/routes/location-reviews';
import type { AdminOfficeAttendance } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Clock-ins to review', href: index() }],
    },
});

type ReviewRow = AdminOfficeAttendance & {
    staff: { id: number; name: string };
};

defineProps<{
    awaiting: ReviewRow[];
    reviewed: ReviewRow[];
}>();

/** The reason being typed for each session, keyed by id. */
const notes = reactive<Record<number, string>>({});

const form = useForm({
    decision: '' as 'approve' | 'decline' | '',
    note: '',
});

/** The session the last submission was for, so its errors show beside it. */
let submittedId: number | null = null;

const review = (row: ReviewRow, decision: 'approve' | 'decline'): void => {
    submittedId = row.id;
    form.decision = decision;
    form.note = notes[row.id] ?? '';
    form.patch(update.url(row.id), {
        preserveScroll: true,
        onSuccess: () => {
            delete notes[row.id];
        },
    });
};

const errorsFor = (row: ReviewRow): string | undefined =>
    submittedId === row.id
        ? (form.errors.note ?? (form.errors as Record<string, string>).review)
        : undefined;
</script>

<template>
    <Head title="Clock-ins to review" />

    <div>
        <PortalPageHeader title="Clock-ins to review">
            <p>
                Staff can clock in and out outside an approved location. The
                session is flagged and counts towards their attendance only once
                you approve it. Decline it, with a reason, if the work should
                not count.
            </p>
        </PortalPageHeader>

        <div class="portal-container space-y-10 py-8 sm:py-10">
            <section class="space-y-3">
                <h2 class="font-heading text-2xl font-bold">
                    Waiting for your review
                </h2>
                <ul
                    v-if="awaiting.length"
                    class="divide-y divide-border border-y border-border bg-card"
                >
                    <li
                        v-for="row in awaiting"
                        :key="row.id"
                        class="space-y-3 px-4 py-5 sm:px-5"
                    >
                        <div
                            class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1"
                        >
                            <p class="font-heading text-lg font-bold">
                                {{ row.staff.name }}
                            </p>
                            <p class="text-muted-foreground tabular-nums">
                                {{ row.date }} · {{ row.clocked_in_time }}–{{
                                    row.clocked_out_time
                                }}
                                <template v-if="row.minutes !== null">
                                    · {{ formatMinutes(row.minutes) }}
                                </template>
                            </p>
                        </div>
                        <div class="space-y-1">
                            <CapturedLocation
                                label="Clock-in"
                                :location="row.clock_in_location"
                                :within-geofence="
                                    row.clocked_in_within_geofence
                                "
                            />
                            <CapturedLocation
                                label="Clock-out"
                                :location="row.clock_out_location"
                                :within-geofence="
                                    row.clocked_out_within_geofence
                                "
                            />
                        </div>
                        <div class="grid gap-2 sm:max-w-xl">
                            <label
                                :for="`review-note-${row.id}`"
                                class="portal-label-text"
                                >Note
                                <span class="font-normal text-muted-foreground"
                                    >(needed to decline; the staff member sees
                                    it)</span
                                ></label
                            >
                            <textarea
                                :id="`review-note-${row.id}`"
                                v-model="notes[row.id]"
                                rows="2"
                                maxlength="500"
                                class="portal-input"
                            />
                            <InputError :message="errorsFor(row)" />
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <SiteButton
                                type="button"
                                :disabled="form.processing"
                                @click="review(row, 'approve')"
                            >
                                <MapPinCheck />
                                Approve: count it
                            </SiteButton>
                            <SiteButton
                                type="button"
                                variant="outline"
                                :disabled="form.processing"
                                @click="review(row, 'decline')"
                            >
                                <MapPinX />
                                Decline
                            </SiteButton>
                        </div>
                    </li>
                </ul>
                <PortalEmptyState
                    v-else
                    :icon="CheckCheck"
                    title="Nothing waiting"
                >
                    When someone you supervise clocks in or out outside an
                    approved location, the session appears here once they clock
                    out.
                </PortalEmptyState>
            </section>

            <section v-if="reviewed.length" class="space-y-3">
                <h2 class="font-heading text-2xl font-bold">
                    Reviewed in the last 60 days
                </h2>
                <ul
                    class="divide-y divide-border border-y border-border bg-card"
                >
                    <li
                        v-for="row in reviewed"
                        :key="row.id"
                        class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 px-4 py-3 sm:px-5"
                    >
                        <span>
                            <span class="font-semibold">{{
                                row.staff.name
                            }}</span>
                            <span class="text-muted-foreground">
                                · {{ row.date }}, {{ row.clocked_in_time }}–{{
                                    row.clocked_out_time
                                }}</span
                            >
                            <span
                                v-if="row.location_review_note"
                                class="block text-[0.9rem] text-muted-foreground"
                                >{{ row.location_review_note }}</span
                            >
                        </span>
                        <span
                            class="text-[0.95rem] font-semibold"
                            :class="
                                row.location_review === 'declined'
                                    ? 'text-destructive'
                                    : 'text-brand-700 dark:text-brand-200'
                            "
                        >
                            {{
                                row.location_review === 'declined'
                                    ? 'Declined'
                                    : 'Approved'
                            }}
                            <span
                                class="font-normal text-muted-foreground"
                                v-if="row.location_reviewed_by"
                            >
                                by {{ row.location_reviewed_by }},
                                {{ row.location_reviewed_on }}</span
                            >
                        </span>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
