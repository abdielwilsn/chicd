<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Download, History } from '@lucide/vue';
import { siteButtonVariants } from '@/components/site/siteButtonVariants';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import RequestDetails from '@/components/staff/RequestDetails.vue';
import RequestTimeline from '@/components/staff/RequestTimeline.vue';
import StatusBadge from '@/components/staff/StatusBadge.vue';
import { cancel, decision, index } from '@/routes/leave';
import type { LeaveRequest, TimelineEntry } from '@/types';

const props = defineProps<{
    leaveRequest: LeaveRequest;
    timeline: TimelineEntry[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'My requests', href: index() },
            { title: 'Request', href: '#' },
        ],
    },
});

const cancelRequest = (): void => {
    if (!window.confirm('Cancel this request?')) {
        return;
    }

    router.delete(cancel.url(props.leaveRequest.id), { preserveScroll: true });
};
</script>

<template>
    <Head :title="`${leaveRequest.category_label} ${leaveRequest.reference}`" />

    <div>
        <PortalPageHeader
            :eyebrow="leaveRequest.reference"
            :title="leaveRequest.type_label"
        >
            <p>{{ leaveRequest.dates }}</p>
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
                    v-if="
                        leaveRequest.status === 'pending' &&
                        leaveRequest.current_officer
                    "
                    class="text-muted-foreground"
                    >With {{ leaveRequest.current_officer }}</span
                >
                <SiteButton
                    v-if="leaveRequest.status === 'pending'"
                    type="button"
                    variant="outline"
                    size="sm"
                    class="ml-auto"
                    @click="cancelRequest"
                >
                    Cancel request
                </SiteButton>
            </div>

            <RequestDetails :leave-request="leaveRequest" />

            <PortalPanel title="Progress" :icon="History">
                <template #description>
                    Each step taken on your request. Some notes between
                    reviewing officers are not shown to you.
                </template>
                <RequestTimeline
                    :request-id="leaveRequest.id"
                    :entries="timeline"
                />
            </PortalPanel>
        </div>
    </div>
</template>
