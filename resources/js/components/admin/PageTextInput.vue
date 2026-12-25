<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import AdminField from '@/components/admin/AdminField.vue';
import type { PageTextFieldType } from '@/types';

const props = defineProps<{
    id: string;
    label: string;
    type: PageTextFieldType;
    hint?: string;
    error?: string;
}>();

const model = defineModel<string | string[]>({ required: true });

const separator = computed(() => (props.type === 'lines' ? '\n' : '\n\n'));

const toText = (value: string | string[]): string =>
    Array.isArray(value) ? value.join(separator.value) : value;

const toValue = (text: string): string | string[] => {
    if (props.type === 'text' || props.type === 'long') {
        return text;
    }

    return text
        .split(props.type === 'lines' ? /\n/ : /\n\s*\n/)
        .map((entry) => entry.trim())
        .filter((entry) => entry !== '');
};

/** What is typed, kept apart so blank lines survive while typing. */
const draft = ref(toText(model.value));

watch(draft, (text) => (model.value = toValue(text)));
watch(model, (value) => {
    if (toText(value) !== toText(toValue(draft.value))) {
        draft.value = toText(value);
    }
});

const guidance = computed(
    () =>
        props.hint ??
        {
            text: undefined,
            long: undefined,
            items: undefined,
            paragraphs: 'Leave a blank line between paragraphs.',
            lines: 'One per line.',
        }[props.type],
);

/** Tall enough to show the text without scrolling, within reason. */
const rows = computed(() => {
    const lines = draft.value
        .split('\n')
        .reduce((total, line) => total + Math.ceil((line.length || 1) / 75), 0);

    return Math.min(24, Math.max(3, lines + 1));
});
</script>

<!-- One piece of a page's wording: a line, a paragraph, several, or a list. -->
<template>
    <AdminField :id="id" :label="label" :hint="guidance" :error="error">
        <input
            v-if="type === 'text'"
            :id="id"
            v-model="draft"
            type="text"
            required
            maxlength="200"
            class="portal-input"
            :aria-invalid="!!error"
        />
        <textarea
            v-else
            :id="id"
            v-model="draft"
            required
            :rows="rows"
            class="portal-input resize-y"
            :aria-invalid="!!error"
        />
    </AdminField>
</template>
