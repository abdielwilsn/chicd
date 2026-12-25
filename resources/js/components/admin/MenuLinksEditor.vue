<script setup lang="ts">
import { ArrowDown, ArrowUp, Plus, Trash2 } from '@lucide/vue';
import AdminField from '@/components/admin/AdminField.vue';
import InputError from '@/components/InputError.vue';
import SiteButton from '@/components/site/SiteButton.vue';

/** A link being edited, with an id so its inputs follow it when moved. */
export type MenuDraft = {
    id: number;
    key: string | null;
    title: string;
    description: string;
    href: string;
    hidden: boolean;
    children: MenuDraft[] | null;
};

const props = defineProps<{
    /** Where the links are in the form, such as "main" or "main.1.children". */
    path: string;
    errors: Record<string, string | undefined>;
    /** Whether the menu shows a line of text under each link. */
    hasDescriptions?: boolean;
    createLink: () => MenuDraft;
}>();

const links = defineModel<MenuDraft[]>({ required: true });

const move = (from: number, to: number): void => {
    links.value.splice(to, 0, ...links.value.splice(from, 1));
};

const errorFor = (position: number, field: string): string | undefined =>
    props.errors[`${props.path}.${position}.${field}`];
</script>

<!-- A list of menu links to rename, reorder, hide and add to. -->
<template>
    <div>
        <InputError :message="errors[path]" class="mb-2" />
        <ol class="space-y-4">
            <li
                v-for="(link, position) in links"
                :key="link.id"
                class="border border-border p-4"
            >
                <div class="grid gap-4 sm:grid-cols-[1fr_auto] sm:items-start">
                    <div
                        class="grid gap-4"
                        :class="{
                            'sm:grid-cols-2': hasDescriptions || !link.key,
                        }"
                    >
                        <AdminField
                            :id="`link-${link.id}-title`"
                            label="Name"
                            :error="errorFor(position, 'title')"
                        >
                            <input
                                :id="`link-${link.id}-title`"
                                v-model="link.title"
                                type="text"
                                required
                                maxlength="60"
                                class="portal-input"
                            />
                        </AdminField>
                        <AdminField
                            v-if="hasDescriptions"
                            :id="`link-${link.id}-description`"
                            label="Text under it"
                            note="(optional)"
                            :error="errorFor(position, 'description')"
                        >
                            <input
                                :id="`link-${link.id}-description`"
                                v-model="link.description"
                                type="text"
                                maxlength="120"
                                class="portal-input"
                            />
                        </AdminField>
                        <AdminField
                            v-if="!link.key"
                            :id="`link-${link.id}-href`"
                            label="Where it goes"
                            :error="errorFor(position, 'href')"
                        >
                            <input
                                :id="`link-${link.id}-href`"
                                v-model="link.href"
                                type="text"
                                required
                                maxlength="500"
                                placeholder="/donate or https://…"
                                class="portal-input"
                            />
                        </AdminField>
                    </div>
                    <div class="flex items-center gap-1 sm:pt-7">
                        <label class="mr-2 flex items-center gap-2">
                            <input
                                type="checkbox"
                                :checked="!link.hidden"
                                @change="link.hidden = !link.hidden"
                            />
                            Show
                        </label>
                        <button
                            type="button"
                            class="p-2 disabled:opacity-30"
                            :disabled="position === 0"
                            @click="move(position, position - 1)"
                        >
                            <ArrowUp class="size-4" />
                            <span class="sr-only"
                                >Move {{ link.title }} up</span
                            >
                        </button>
                        <button
                            type="button"
                            class="p-2 disabled:opacity-30"
                            :disabled="position === links.length - 1"
                            @click="move(position, position + 1)"
                        >
                            <ArrowDown class="size-4" />
                            <span class="sr-only"
                                >Move {{ link.title }} down</span
                            >
                        </button>
                        <button
                            v-if="!link.key"
                            type="button"
                            class="p-2 text-destructive"
                            @click="links.splice(position, 1)"
                        >
                            <Trash2 class="size-4" />
                            <span class="sr-only">Remove {{ link.title }}</span>
                        </button>
                    </div>
                </div>
                <details v-if="link.children" class="mt-4">
                    <summary class="cursor-pointer font-semibold">
                        Links under {{ link.title }} ({{
                            link.children.length
                        }})
                    </summary>
                    <MenuLinksEditor
                        v-model="link.children"
                        :path="`${path}.${position}.children`"
                        :errors="errors"
                        has-descriptions
                        :create-link="createLink"
                        class="mt-3"
                    />
                </details>
            </li>
        </ol>
        <SiteButton
            type="button"
            variant="outline"
            size="sm"
            class="mt-4"
            @click="links.push(createLink())"
        >
            <Plus /> Add a link
        </SiteButton>
    </div>
</template>
