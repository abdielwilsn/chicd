<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import PageHeader from '@/components/site/PageHeader.vue';
import SiteButton from '@/components/site/SiteButton.vue';

const props = defineProps<{
    email: string;
    isUnsubscribed: boolean;
    /** The subscriber's own signed link. */
    action: string;
}>();

const isProcessing = ref(false);

const unsubscribe = (): void => {
    router.post(
        props.action,
        {},
        {
            onStart: () => (isProcessing.value = true),
            onFinish: () => (isProcessing.value = false),
        },
    );
};
</script>

<template>
    <Head title="Unsubscribe" />

    <div>
        <PageHeader
            eyebrow="Newsletter"
            :title="isUnsubscribed ? 'You are unsubscribed' : 'Unsubscribe'"
            :breadcrumbs="[{ title: 'Unsubscribe', href: action }]"
        >
            <p v-if="isUnsubscribed" role="status">
                {{ email }} will not receive any more updates from CHICD. You
                can subscribe again on this website at any time.
            </p>
            <p v-else>Stop sending CHICD updates to {{ email }}?</p>
        </PageHeader>

        <section v-if="!isUnsubscribed" class="py-14">
            <div class="site-container">
                <SiteButton :disabled="isProcessing" @click="unsubscribe">
                    Unsubscribe
                </SiteButton>
            </div>
        </section>
    </div>
</template>
