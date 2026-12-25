<script setup lang="ts">
import { computed } from 'vue';
import MenuLink from '@/components/site/MenuLink.vue';

defineOptions({ inheritAttrs: false });

const props = defineProps<{
    text: string;
    /** The words that become a link, where the text has them. */
    phrase: string;
    href: string;
}>();

const parts = computed(() => {
    const start = props.text.indexOf(props.phrase);

    return start === -1
        ? null
        : {
              before: props.text.slice(0, start),
              after: props.text.slice(start + props.phrase.length),
          };
});
</script>

<!-- Text an administrator wrote, with one phrase in it made a link. -->
<template>
    <template v-if="parts"
        >{{ parts.before
        }}<MenuLink :href="href" v-bind="$attrs">{{ phrase }}</MenuLink
        >{{ parts.after }}</template
    >
    <template v-else>{{ text }}</template>
</template>
