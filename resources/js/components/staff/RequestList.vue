<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';
import StatusBadge from '@/components/staff/StatusBadge.vue';
import { show } from '@/routes/reviews';
import type { LeaveRequest } from '@/types';

defineProps<{
    leaveRequests: LeaveRequest[];
    empty: string;
}>();
</script>

<!-- Requests from staff, each linking to the reviewing officer's view. -->
<template>
    <ul
        v-if="leaveRequests.length"
        class="divide-y divide-border border-y border-border bg-card"
    >
        <li v-for="leaveRequest in leaveRequests" :key="leaveRequest.id">
            <Link
                :href="show(leaveRequest.id)"
                class="flex items-center gap-4 px-4 py-4 hover:bg-secondary/60"
            >
                <div class="min-w-0 flex-1 space-y-1">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <StatusBadge
                            :status="leaveRequest.status"
                            :label="leaveRequest.status_label"
                        />
                        <span class="font-heading font-bold">{{
                            leaveRequest.staff_name
                        }}</span>
                        <span
                            v-if="leaveRequest.staff_department"
                            class="text-muted-foreground"
                            >{{ leaveRequest.staff_department }}</span
                        >
                    </div>
                    <p class="text-[0.95rem]">
                        {{ leaveRequest.type_label }} ·
                        {{ leaveRequest.dates }}
                        <span class="text-muted-foreground"
                            >· {{ leaveRequest.reference }}</span
                        >
                    </p>
                    <p
                        v-if="
                            leaveRequest.status === 'pending' &&
                            leaveRequest.current_officer
                        "
                        class="text-[0.9rem] text-muted-foreground"
                    >
                        With {{ leaveRequest.current_officer }}
                    </p>
                    <p
                        v-else-if="leaveRequest.decided_by"
                        class="text-[0.9rem] text-muted-foreground"
                    >
                        {{ leaveRequest.status_label }} by
                        {{ leaveRequest.decided_by }}
                    </p>
                </div>
                <ChevronRight class="size-5 shrink-0 text-muted-foreground" />
            </Link>
        </li>
    </ul>
    <p v-else class="text-muted-foreground">{{ empty }}</p>
</template>
