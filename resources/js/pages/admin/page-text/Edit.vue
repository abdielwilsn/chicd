<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, ExternalLink, Plus, Trash2 } from '@lucide/vue';
import PageTextInput from '@/components/admin/PageTextInput.vue';
import InputError from '@/components/InputError.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import { Spinner } from '@/components/ui/spinner';
import { destroy, index, update } from '@/routes/admin/page-text';
import type { EditablePage, PageTextField, PageTextSection } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Page text', href: index() }],
    },
});

type Value = string | string[];
/** An entry of a list, with an id so its inputs follow it when moved. */
type Entry = { id: number; values: Record<string, Value> };

const props = defineProps<{
    page: EditablePage;
    sections: PageTextSection[];
    text: Record<string, Value | Record<string, Value>[]>;
}>();

let nextId = 0;
const entry = (values: Record<string, Value>): Entry => ({
    id: nextId++,
    values: { ...values },
});

const fields = props.sections.flatMap((section) => section.fields);
const listFields = fields.filter((field) => field.type === 'items');
const plainFields = fields.filter((field) => field.type !== 'items');

const form = useForm({
    plain: Object.fromEntries(
        plainFields.map((field) => [
            field.name,
            props.text[field.name] as Value,
        ]),
    ),
    lists: Object.fromEntries(
        listFields.map((field) => [
            field.name,
            (props.text[field.name] as Record<string, Value>[]).map(entry),
        ]),
    ),
});

/** The error for a field, or for one of its paragraphs or lines. */
const errorFor = (path: string): string | undefined => {
    const errors = form.errors as Record<string, string | undefined>;
    const key = Object.keys(errors).find(
        (name) =>
            name === `text.${path}` ||
            new RegExp(`^text\\.${path.replaceAll('.', '\\.')}\\.\\d+$`).test(
                name,
            ),
    );

    return key ? errors[key] : undefined;
};

const add = (field: PageTextField): void => {
    form.lists[field.name].push(
        entry(
            Object.fromEntries(
                Object.entries(field.fields ?? {}).map(([name, { type }]) => [
                    name,
                    type === 'paragraphs' || type === 'lines' ? [] : '',
                ]),
            ),
        ),
    );
};

const move = (field: PageTextField, from: number, to: number): void => {
    const list = form.lists[field.name];
    list.splice(to, 0, ...list.splice(from, 1));
};

const save = (): void => {
    form.transform(({ plain, lists }) => ({
        text: {
            ...plain,
            ...Object.fromEntries(
                Object.entries(lists).map(([name, entries]) => [
                    name,
                    entries.map(({ values }) => values),
                ]),
            ),
        },
    })).put(update.url(props.page.key), {
        preserveScroll: true,
        onSuccess: () => form.defaults(),
    });
};

const restore = (): void => {
    if (
        window.confirm(
            'Put back the original text of this page? The changes made to it will be lost.',
        )
    ) {
        router.delete(destroy.url(props.page.key), { preserveState: false });
    }
};
</script>

<template>
    <Head :title="page.label" />

    <div>
        <PortalPageHeader eyebrow="Admin · Page text" :title="page.label">
            <p>
                {{ page.note }} Changes show on the website as soon as they are
                saved.
            </p>
            <template #actions>
                <a
                    :href="page.url"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center gap-2 font-semibold underline"
                >
                    View the page <ExternalLink class="size-4" />
                </a>
            </template>
        </PortalPageHeader>

        <form
            class="portal-container space-y-8 py-8 sm:py-10"
            @submit.prevent="save"
        >
            <PortalPanel
                v-for="section in sections"
                :key="section.title"
                :title="section.title"
            >
                <div class="grid max-w-3xl gap-6">
                    <template v-for="field in section.fields" :key="field.name">
                        <PageTextInput
                            v-if="field.type !== 'items'"
                            :id="`text-${field.name}`"
                            v-model="form.plain[field.name]"
                            :label="field.label"
                            :type="field.type"
                            :hint="field.hint"
                            :error="errorFor(field.name)"
                        />
                        <fieldset v-else>
                            <legend class="portal-label-text">
                                {{ field.label }}
                            </legend>
                            <InputError
                                :message="errorFor(field.name)"
                                class="mt-1.5"
                            />
                            <ol class="mt-2 space-y-5">
                                <li
                                    v-for="(item, position) in form.lists[
                                        field.name
                                    ]"
                                    :key="item.id"
                                    class="space-y-4 border border-border p-4 sm:p-5"
                                >
                                    <div
                                        v-if="!field.fixed"
                                        class="flex items-center gap-1"
                                    >
                                        <span
                                            class="mr-auto text-[0.95rem] text-muted-foreground"
                                            >{{ position + 1 }}</span
                                        >
                                        <button
                                            type="button"
                                            class="p-2 disabled:opacity-30"
                                            :disabled="position === 0"
                                            @click="
                                                move(
                                                    field,
                                                    position,
                                                    position - 1,
                                                )
                                            "
                                        >
                                            <ArrowUp class="size-4" />
                                            <span class="sr-only"
                                                >Move {{ field.item }}
                                                {{ position + 1 }} up</span
                                            >
                                        </button>
                                        <button
                                            type="button"
                                            class="p-2 disabled:opacity-30"
                                            :disabled="
                                                position ===
                                                form.lists[field.name].length -
                                                    1
                                            "
                                            @click="
                                                move(
                                                    field,
                                                    position,
                                                    position + 1,
                                                )
                                            "
                                        >
                                            <ArrowDown class="size-4" />
                                            <span class="sr-only"
                                                >Move {{ field.item }}
                                                {{ position + 1 }} down</span
                                            >
                                        </button>
                                        <button
                                            type="button"
                                            class="p-2 text-destructive disabled:opacity-30"
                                            :disabled="
                                                form.lists[field.name]
                                                    .length === 1
                                            "
                                            @click="
                                                form.lists[field.name].splice(
                                                    position,
                                                    1,
                                                )
                                            "
                                        >
                                            <Trash2 class="size-4" />
                                            <span class="sr-only"
                                                >Remove {{ field.item }}
                                                {{ position + 1 }}</span
                                            >
                                        </button>
                                    </div>
                                    <PageTextInput
                                        v-for="(
                                            itemField, name
                                        ) in field.fields"
                                        :id="`text-${field.name}-${item.id}-${name}`"
                                        :key="name"
                                        v-model="item.values[name]"
                                        :label="itemField.label"
                                        :type="itemField.type"
                                        :error="
                                            errorFor(
                                                `${field.name}.${position}.${name}`,
                                            )
                                        "
                                    />
                                </li>
                            </ol>
                            <SiteButton
                                v-if="
                                    !field.fixed &&
                                    form.lists[field.name].length <
                                        (field.max ?? 12)
                                "
                                type="button"
                                variant="outline"
                                size="sm"
                                class="mt-4"
                                @click="add(field)"
                            >
                                <Plus /> Add a {{ field.item }}
                            </SiteButton>
                        </fieldset>
                    </template>
                </div>
            </PortalPanel>

            <p v-if="form.hasErrors" class="text-destructive" role="alert">
                Not saved. Check the fields marked above.
            </p>
            <div class="flex flex-wrap gap-3">
                <SiteButton type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    Save text
                </SiteButton>
                <SiteButton
                    v-if="page.isChanged"
                    type="button"
                    variant="outline"
                    @click="restore"
                >
                    Put back the original text
                </SiteButton>
            </div>
        </form>
    </div>
</template>
