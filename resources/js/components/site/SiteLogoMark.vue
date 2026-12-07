<script setup lang="ts">
type Props = {
    /** Use on dark backgrounds: sets the mark on a white disc so its navy stays visible. */
    inverted?: boolean;
};

withDefaults(defineProps<Props>(), {
    inverted: false,
});
</script>

<template>
    <img
        src="/images/logo-mark.png"
        alt=""
        aria-hidden="true"
        width="492"
        height="512"
        class="shrink-0 object-contain"
        :class="{ 'rounded-full bg-white p-1': inverted }"
    />
</template>
