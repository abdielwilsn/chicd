<script setup lang="ts">
import { computed } from 'vue';
import type { LeaveRequest } from '@/types';

type Props = {
    leaveRequest: LeaveRequest & {
        staff_line_manager?: string | null;
        staff_supervisor?: string | null;
    };
    /** Show who made the request, for reviewing officers. */
    showApplicant?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    showApplicant: false,
});

const rows = computed(() => {
    const request = props.leaveRequest;
    const applicant = props.showApplicant
        ? [
              ['Staff member', request.staff_name],
              ['Staff ID', request.staff_number],
              ['Job title', request.staff_job_title],
              ['Department or unit', request.staff_department],
              ['Line manager', request.staff_line_manager],
              ['Technical supervisor', request.staff_supervisor],
          ]
        : [];

    return [
        ...applicant,
        ['Kind of request', request.category_label],
        ['Type', request.type_label],
        ['Dates', request.dates],
        [
            'Length',
            request.category === 'permission'
                ? `${request.starts_at_time}–${request.ends_at_time}`
                : `${request.calendar_days} calendar day${request.calendar_days === 1 ? '' : 's'}`,
        ],
        ['Requested', request.requested_at],
        ['Reason', request.reason],
        ['Decided by', request.decided_by],
        ['Decided on', request.decided_at],
        ['Decision note', request.decision_note],
    ].filter((row): row is [string, string] => !!row[1]);
});
</script>

<!-- The facts of a leave, absence or permission request. -->
<template>
    <dl
        class="grid gap-x-8 gap-y-4 bg-card px-5 py-6 ring-1 ring-border sm:grid-cols-2 sm:px-8"
    >
        <div v-for="[label, value] in rows" :key="label">
            <dt class="text-[0.9rem] font-semibold text-muted-foreground">
                {{ label }}
            </dt>
            <dd class="whitespace-pre-line">{{ value }}</dd>
        </div>
    </dl>
</template>
