<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Eye, EyeOff, UserPlus, Users } from '@lucide/vue';
import AdminRowActions from '@/components/admin/AdminRowActions.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalEmptyState from '@/components/staff/PortalEmptyState.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import StatusBadge from '@/components/staff/StatusBadge.vue';
import { usePermissions } from '@/composables/usePermissions';
import about from '@/routes/about';
import {
    create,
    destroy,
    edit,
    index,
    order,
    pageVisibility,
} from '@/routes/admin/team';
import type { AdminTeamMember } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Team page', href: index() }],
    },
});

const props = defineProps<{
    members: AdminTeamMember[];
    /** Whether visitors can see the Leadership & Team page. */
    isPageVisible: boolean;
}>();

const { can } = usePermissions();

const setPageVisible = (isVisible: boolean): void => {
    if (
        !window.confirm(
            isVisible
                ? 'Show the Leadership & Team page on the website? It will appear in the menus straight away.'
                : 'Hide the Leadership & Team page? Visitors will no longer be able to open it.',
        )
    ) {
        return;
    }

    router.put(
        pageVisibility.url(),
        { is_visible: isVisible },
        { preserveScroll: true },
    );
};

/** The people in the same section, in page order. */
const sectionOf = (member: AdminTeamMember): AdminTeamMember[] =>
    props.members.filter((each) => each.section === member.section);

const move = (member: AdminTeamMember, offset: -1 | 1): void => {
    const ids = sectionOf(member).map((each) => each.id);
    const from = ids.indexOf(member.id);
    const to = from + offset;

    if (to < 0 || to >= ids.length) {
        return;
    }

    [ids[from], ids[to]] = [ids[to], ids[from]];

    router.put(order.url(), { ids }, { preserveScroll: true });
};

const isFirstInSection = (member: AdminTeamMember): boolean =>
    sectionOf(member)[0]?.id === member.id;

const isLastInSection = (member: AdminTeamMember): boolean =>
    sectionOf(member).at(-1)?.id === member.id;
</script>

<template>
    <Head title="Team page" />

    <div>
        <PortalPageHeader eyebrow="Admin · Website" title="Team page">
            <p>
                The people shown on the Leadership &amp; Team page. This list is
                separate from staff portal accounts.
            </p>
            <template #actions>
                <SiteButton :href="create.url()" variant="donate">
                    <UserPlus />
                    Add a person
                </SiteButton>
            </template>
        </PortalPageHeader>

        <div class="portal-container space-y-8 py-8 sm:py-10">
            <section
                class="flex flex-wrap items-center gap-4 border-l-4 bg-card px-5 py-4 ring-1 ring-border"
                :class="isPageVisible ? 'border-brand-600' : 'border-sun-400'"
                aria-labelledby="team-page-visibility"
            >
                <div class="min-w-0 flex-1">
                    <h2
                        id="team-page-visibility"
                        class="font-heading text-lg font-bold"
                    >
                        Leadership &amp; Team page:
                        {{ isPageVisible ? 'shown on the website' : 'hidden' }}
                    </h2>
                    <p class="text-[0.95rem] text-muted-foreground">
                        <template v-if="isPageVisible"
                            >Visitors can open it from the About Us
                            menu.</template
                        >
                        <template v-else
                            >Visitors cannot open it and it is left out of the
                            menus. You can still
                            <a
                                :href="about.leadership.url()"
                                target="_blank"
                                rel="noopener"
                                class="font-semibold underline"
                                >preview it</a
                            >.</template
                        >
                    </p>
                </div>
                <SiteButton
                    v-if="can('website.publish')"
                    type="button"
                    :variant="isPageVisible ? 'outline' : 'primary'"
                    size="sm"
                    @click="setPageVisible(!isPageVisible)"
                >
                    <EyeOff v-if="isPageVisible" />
                    <Eye v-else />
                    {{ isPageVisible ? 'Hide the page' : 'Show the page' }}
                </SiteButton>
            </section>

            <div
                v-if="members.length"
                class="overflow-x-auto border-y border-border bg-card"
            >
                <table class="w-full min-w-[44rem] text-left">
                    <thead
                        class="bg-secondary font-display text-[0.85rem] font-bold tracking-[0.1em] uppercase"
                    >
                        <tr>
                            <th class="px-4 py-3">Name</th>
                            <th class="px-4 py-3">Section</th>
                            <th class="px-4 py-3">Order</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">
                                <span class="sr-only">Actions</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="member in members" :key="member.id">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <img
                                        v-if="member.photo_url"
                                        :src="member.photo_url"
                                        alt=""
                                        class="size-11 shrink-0 rounded-full object-cover"
                                    />
                                    <span
                                        v-else
                                        class="flex size-11 shrink-0 items-center justify-center rounded-full bg-secondary font-display font-bold"
                                        aria-hidden="true"
                                        >{{ member.initials }}</span
                                    >
                                    <div>
                                        <span class="font-heading font-bold">{{
                                            member.name
                                        }}</span>
                                        <span
                                            class="block text-[0.9rem] text-muted-foreground"
                                            >{{ member.position }}</span
                                        >
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                {{ member.section_label }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex gap-1">
                                    <button
                                        type="button"
                                        class="rounded p-1.5 hover:bg-secondary disabled:opacity-30"
                                        :disabled="isFirstInSection(member)"
                                        :aria-label="`Move ${member.name} earlier`"
                                        @click="move(member, -1)"
                                    >
                                        <ArrowUp class="size-4" />
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded p-1.5 hover:bg-secondary disabled:opacity-30"
                                        :disabled="isLastInSection(member)"
                                        :aria-label="`Move ${member.name} later`"
                                        @click="move(member, 1)"
                                    >
                                        <ArrowDown class="size-4" />
                                    </button>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <StatusBadge
                                    :status="
                                        member.is_published
                                            ? 'approved'
                                            : 'pending'
                                    "
                                    :label="
                                        member.is_published ? 'Shown' : 'Hidden'
                                    "
                                />
                            </td>
                            <td class="px-4 py-3">
                                <AdminRowActions
                                    :edit-href="edit.url(member.id)"
                                    :destroy-url="destroy.url(member.id)"
                                    content-type="team"
                                    :content-id="member.id"
                                    :is-published="member.is_published"
                                    :confirm-message="`Remove ${member.name} from the team page?`"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <PortalEmptyState v-else :icon="Users" title="No one listed yet">
                Add the executive leadership and team members to show them on
                the Leadership &amp; Team page.
            </PortalEmptyState>
        </div>
    </div>
</template>
