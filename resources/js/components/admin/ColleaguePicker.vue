<script setup lang="ts">
import { X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import type { Colleague } from '@/types';

type Props = {
    id: string;
    colleagues: Colleague[];
    placeholder?: string;
    /** Colleagues who cannot be chosen, such as the staff member themselves. */
    exclude?: number[];
    invalid?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    placeholder: 'Search by name or staff ID',
    exclude: () => [],
    invalid: false,
});

const selected = defineModel<number | null>({ required: true });

const query = ref('');
const isOpen = ref(false);
const highlighted = ref(0);

const selectedColleague = computed(
    () =>
        props.colleagues.find((colleague) => colleague.id === selected.value) ??
        null,
);

watch(
    selectedColleague,
    (colleague) => {
        query.value = colleague?.name ?? '';
    },
    { immediate: true },
);

const matches = computed(() => {
    const words = query.value.toLowerCase().split(/\s+/).filter(Boolean);
    const searching = query.value !== (selectedColleague.value?.name ?? '');

    return props.colleagues
        .filter((colleague) => !props.exclude.includes(colleague.id))
        .filter((colleague) => {
            if (!searching) {
                return true;
            }

            const haystack =
                `${colleague.name} ${colleague.detail}`.toLowerCase();

            return words.every((word) => haystack.includes(word));
        })
        .slice(0, 8);
});

const choose = (colleague: Colleague): void => {
    selected.value = colleague.id;
    query.value = colleague.name;
    isOpen.value = false;
};

const clear = (): void => {
    selected.value = null;
    query.value = '';
};

const onInput = (): void => {
    isOpen.value = true;
    highlighted.value = 0;
};

const onBlur = (): void => {
    window.setTimeout(() => {
        isOpen.value = false;
        query.value = selectedColleague.value?.name ?? '';
    }, 150);
};

const onKeydown = (event: KeyboardEvent): void => {
    if (event.key === 'ArrowDown') {
        event.preventDefault();
        isOpen.value = true;
        highlighted.value = Math.min(
            highlighted.value + 1,
            matches.value.length - 1,
        );
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        highlighted.value = Math.max(highlighted.value - 1, 0);
    } else if (event.key === 'Enter' && isOpen.value) {
        event.preventDefault();
        const colleague = matches.value[highlighted.value];

        if (colleague) {
            choose(colleague);
        }
    } else if (event.key === 'Escape') {
        isOpen.value = false;
    }
};
</script>

<!--
    A searchable list of colleagues: type part of a name or staff ID, then
    choose. Used for managers, supervisors and the officers a request is
    forwarded to.
-->
<template>
    <div class="relative">
        <input
            :id="id"
            v-model="query"
            type="text"
            role="combobox"
            autocomplete="off"
            class="portal-input pr-9"
            :placeholder="placeholder"
            :aria-expanded="isOpen"
            :aria-controls="`${id}-options`"
            :aria-invalid="invalid"
            @focus="isOpen = true"
            @input="onInput"
            @blur="onBlur"
            @keydown="onKeydown"
        />
        <button
            v-if="selected !== null"
            type="button"
            class="absolute top-1/2 right-2 -translate-y-1/2 rounded p-1 text-muted-foreground hover:text-foreground"
            :aria-label="`Clear ${selectedColleague?.name ?? 'choice'}`"
            @click="clear"
        >
            <X class="size-4" />
        </button>
        <ul
            v-if="isOpen && matches.length"
            :id="`${id}-options`"
            role="listbox"
            class="absolute z-50 mt-1 max-h-72 w-full overflow-y-auto border border-border bg-popover py-1 shadow-lg"
        >
            <li
                v-for="(colleague, index) in matches"
                :key="colleague.id"
                role="option"
                :aria-selected="colleague.id === selected"
                class="cursor-pointer px-3 py-2"
                :class="
                    index === highlighted
                        ? 'bg-secondary'
                        : 'hover:bg-secondary'
                "
                @mousedown.prevent="choose(colleague)"
            >
                <span class="font-semibold">{{ colleague.name }}</span>
                <span
                    v-if="colleague.detail"
                    class="block text-[0.9rem] text-muted-foreground"
                    >{{ colleague.detail }}</span
                >
            </li>
        </ul>
        <p
            v-else-if="isOpen && query && !matches.length"
            class="absolute z-50 mt-1 w-full border border-border bg-popover px-3 py-2 text-muted-foreground shadow-lg"
        >
            No one matches "{{ query }}".
        </p>
    </div>
</template>
