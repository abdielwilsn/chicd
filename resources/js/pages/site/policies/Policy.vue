<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Info } from '@lucide/vue';
import { computed } from 'vue';
import PageHeader from '@/components/site/PageHeader.vue';
import TextWithLink from '@/components/site/TextWithLink.vue';
import { usePageText } from '@/composables/usePageText';
import { contact } from '@/routes';
import policies from '@/routes/policies';

type PolicyKey = 'privacy' | 'safeguarding' | 'terms';

type Props = {
    policy: PolicyKey;
};

const props = defineProps<Props>();

const copy = usePageText(`policy_${props.policy}`);

const href = computed(() => policies[props.policy].url());
</script>

<template>
    <Head :title="copy.text('title')" />

    <div>
        <PageHeader
            eyebrow="Policies & Accountability"
            :title="copy.text('title')"
            :breadcrumbs="[
                {
                    title: 'Policies & Accountability',
                    href: policies.index.url(),
                },
                { title: copy.text('title'), href: href },
            ]"
        >
            <p>{{ copy.text('intro') }}</p>
        </PageHeader>

        <section class="py-16 sm:py-20">
            <div class="site-container max-w-3xl">
                <div
                    class="flex gap-3 border-l-4 border-sun-400 bg-white p-5 text-stone-700"
                >
                    <Info class="mt-0.5 size-5 shrink-0 text-brand-600" />
                    <p>
                        <TextWithLink
                            :text="copy.text('notice')"
                            phrase="Policies & Accountability"
                            :href="policies.index.url()"
                            class="font-semibold text-brand-700 underline"
                        />
                    </p>
                </div>

                <div class="mt-12 space-y-10">
                    <section
                        v-for="section in copy.items('sections')"
                        :key="section.heading"
                    >
                        <h2
                            class="font-heading text-[1.6rem] font-bold text-ink"
                        >
                            {{ section.heading }}
                        </h2>
                        <div class="site-prose mt-3">
                            <p
                                v-for="paragraph in section.paragraphs"
                                :key="paragraph"
                            >
                                {{ paragraph }}
                            </p>
                        </div>
                    </section>
                </div>

                <p class="mt-12 border-t border-stone-200 pt-6 text-stone-600">
                    Questions about this policy?
                    <Link
                        :href="contact()"
                        class="font-semibold text-brand-700 hover:underline"
                        >Contact us</Link
                    >.
                </p>
            </div>
        </section>
    </div>
</template>
