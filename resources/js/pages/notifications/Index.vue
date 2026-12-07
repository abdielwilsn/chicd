<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Bell, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalEmptyState from '@/components/staff/PortalEmptyState.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import { index, read, show } from '@/routes/notifications';
import type { PortalNotification } from '@/types';

const props = defineProps<{
    notifications: PortalNotification[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Notifications', href: index() }],
    },
});

const hasUnread = computed(() =>
    props.notifications.some((notification) => !notification.is_read),
);

const markAllRead = (): void => {
    router.post(read.url(), {}, { preserveScroll: true });
};
</script>

<template>
    <Head title="Notifications" />

    <div>
        <PortalPageHeader title="Notifications">
            <p>Requests sent to you, decisions, comments and replies.</p>
            <template v-if="hasUnread" #actions>
                <SiteButton
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="markAllRead"
                >
                    Mark all as read
                </SiteButton>
            </template>
        </PortalPageHeader>

        <div class="portal-container py-8 sm:py-10">
            <ul
                v-if="notifications.length"
                class="divide-y divide-border border-y border-border bg-card"
            >
                <li
                    v-for="notification in notifications"
                    :key="notification.id"
                >
                    <Link
                        :href="show(notification.id)"
                        class="flex items-center gap-4 px-4 py-4 hover:bg-secondary/60"
                    >
                        <span
                            class="size-2.5 shrink-0 rounded-full"
                            :class="
                                notification.is_read
                                    ? 'bg-transparent'
                                    : 'bg-sun-400'
                            "
                            aria-hidden="true"
                        />
                        <span class="min-w-0 flex-1">
                            <span
                                class="block"
                                :class="{
                                    'font-semibold': !notification.is_read,
                                }"
                                >{{ notification.message }}</span
                            >
                            <span
                                class="block text-[0.9rem] text-muted-foreground"
                                >{{ notification.at }}
                                <span
                                    v-if="!notification.is_read"
                                    class="sr-only"
                                    >(unread)</span
                                ></span
                            >
                        </span>
                        <ChevronRight
                            class="size-5 shrink-0 text-muted-foreground"
                        />
                    </Link>
                </li>
            </ul>
            <PortalEmptyState v-else :icon="Bell" title="No notifications">
                You will be told here when a request is sent to you, decided or
                commented on.
            </PortalEmptyState>
        </div>
    </div>
</template>
