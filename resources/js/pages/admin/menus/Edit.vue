<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import type { MenuDraft } from '@/components/admin/MenuLinksEditor.vue';
import MenuLinksEditor from '@/components/admin/MenuLinksEditor.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import { Spinner } from '@/components/ui/spinner';
import type { SiteNavGroup } from '@/lib/siteContent';
import {
    footerPolicyLinks,
    footerQuickLinks,
    mainNavigation,
} from '@/lib/siteContent';
import { destroy, edit, update } from '@/routes/admin/menus';
import type { SavedMenuLink } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Menus', href: edit() }],
    },
});

const page = usePage();
const saved = page.props.site.menus;

let nextId = 0;

const createLink = (): MenuDraft => ({
    id: nextId++,
    key: null,
    title: '',
    description: '',
    href: '',
    hidden: false,
    children: null,
});

/** The built-in links with the saved changes, hidden ones included. */
const draftsFrom = (
    builtIn: SiteNavGroup[],
    savedLinks: SavedMenuLink[] | null | undefined,
): MenuDraft[] => {
    const known = (savedLinks ?? []).filter(
        (link) => !link.key || builtIn.some(({ key }) => key === link.key),
    );
    const missing = builtIn.filter(
        ({ key }) => !known.some((link) => link.key === key),
    );

    return [
        ...known.map((link): MenuDraft => {
            const children = builtIn.find(
                ({ key }) => key === link.key,
            )?.children;

            return {
                ...createLink(),
                key: link.key ?? null,
                title: link.title,
                description: link.description ?? '',
                href: link.href ?? '',
                hidden: link.hidden,
                children: children ? draftsFrom(children, link.children) : null,
            };
        }),
        ...missing.map((link): MenuDraft => ({
            ...createLink(),
            key: link.key ?? null,
            title: link.title,
            description: link.description ?? '',
            children: link.children ? draftsFrom(link.children, null) : null,
        })),
    ];
};

const form = useForm({
    main: draftsFrom(mainNavigation, saved?.main),
    quick: draftsFrom(footerQuickLinks, saved?.quick),
    policies: draftsFrom(footerPolicyLinks, saved?.policies),
});

const toSaved = (links: MenuDraft[]): SavedMenuLink[] =>
    links.map((link) => ({
        key: link.key,
        title: link.title,
        description: link.description || null,
        href: link.key ? null : link.href,
        hidden: link.hidden,
        children: link.children ? toSaved(link.children) : null,
    }));

const save = (): void => {
    form.transform(({ main, quick, policies }) => ({
        main: toSaved(main),
        quick: toSaved(quick),
        policies: toSaved(policies),
    })).put(update.url(), { preserveScroll: true });
};

const restore = (): void => {
    if (
        window.confirm(
            'Put back the original menus? The changes made to them will be lost.',
        )
    ) {
        router.delete(destroy.url(), { preserveState: false });
    }
};
</script>

<template>
    <Head title="Menus" />

    <div>
        <PortalPageHeader eyebrow="Admin · Website" title="Menus">
            <p>
                The links at the top and bottom of the website. Rename them,
                change their order, untick Show to hide one, or add your own.
                Hiding a link does not take its page off the website.
            </p>
        </PortalPageHeader>

        <form
            class="portal-container space-y-8 py-8 sm:py-10"
            @submit.prevent="save"
        >
            <PortalPanel title="Main menu">
                <template #description>
                    Programmes added under Programmes appear under Our Work by
                    themselves. Leadership &amp; Team appears only while the
                    team page is shown.
                </template>
                <MenuLinksEditor
                    v-model="form.main"
                    path="main"
                    :errors="form.errors"
                    :create-link="createLink"
                />
            </PortalPanel>
            <PortalPanel title="Footer: Quick Links">
                <MenuLinksEditor
                    v-model="form.quick"
                    path="quick"
                    :errors="form.errors"
                    :create-link="createLink"
                />
            </PortalPanel>
            <PortalPanel title="Footer: Policies & Accountability">
                <MenuLinksEditor
                    v-model="form.policies"
                    path="policies"
                    :errors="form.errors"
                    :create-link="createLink"
                />
            </PortalPanel>

            <p v-if="form.hasErrors" class="text-destructive" role="alert">
                Not saved. Check the links marked above, including those inside
                each menu.
            </p>
            <div class="flex flex-wrap gap-3">
                <SiteButton type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    Save menus
                </SiteButton>
                <SiteButton
                    v-if="page.props.site.menus"
                    type="button"
                    variant="outline"
                    @click="restore"
                >
                    Put back the original menus
                </SiteButton>
            </div>
        </form>
    </div>
</template>
