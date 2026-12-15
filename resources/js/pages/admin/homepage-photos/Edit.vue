<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ImageUp, RotateCcw } from '@lucide/vue';
import AdminField from '@/components/admin/AdminField.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import { Spinner } from '@/components/ui/spinner';
import { useThematicAreas } from '@/composables/useThematicAreas';
import { home } from '@/routes';
import { index as gallery } from '@/routes/admin/gallery';
import { destroy, edit, update } from '@/routes/admin/homepage-photos';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Homepage photos', href: edit() }],
    },
});

defineProps<{
    /** Published gallery items chosen to show in the hero instead. */
    heroMediaCount: number;
}>();

const page = usePage();
const areas = useThematicAreas();

/** One upload form per thematic area. */
const forms = Object.fromEntries(
    areas.value.map((area) => [
        area.slug,
        useForm({ photo: null as File | null, alt: '' }),
    ]),
);

const isReplaced = (slug: string): boolean =>
    page.props.site.thematicImages[slug] !== undefined;

const pick = (slug: string, event: Event): void => {
    forms[slug].photo = (event.target as HTMLInputElement).files?.[0] ?? null;
};

const save = (slug: string): void => {
    forms[slug].post(update.url(slug), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => forms[slug].reset(),
    });
};

const restore = (slug: string, title: string): void => {
    if (
        !window.confirm(
            `Go back to the original photograph for "${title}"? The one uploaded is deleted.`,
        )
    ) {
        return;
    }

    router.delete(destroy.url(slug), { preserveScroll: true });
};
</script>

<template>
    <Head title="Homepage photos" />

    <div>
        <PortalPageHeader eyebrow="Admin · Website" title="Homepage photos">
            <p>
                The
                <a
                    :href="home.url()"
                    target="_blank"
                    rel="noopener"
                    class="font-semibold underline"
                    >home page</a
                >
                hero shows these five photographs in turn, one for each thematic
                area. The same photographs illustrate the areas on the home page
                and under Our Work. Replace any of them here; the website shows
                the new photograph straight away.
            </p>
        </PortalPageHeader>

        <div class="portal-container space-y-8 py-8 sm:py-10">
            <p
                v-if="heroMediaCount > 0"
                class="border-l-4 border-sun-400 bg-card px-5 py-4 ring-1 ring-border"
            >
                {{ heroMediaCount }}
                {{ heroMediaCount === 1 ? 'item' : 'items' }} in the
                <a :href="gallery.url()" class="font-semibold underline"
                    >Media gallery</a
                >
                {{ heroMediaCount === 1 ? 'is' : 'are' }} chosen for the home
                page hero, so the hero shows
                {{ heroMediaCount === 1 ? 'it' : 'them' }} instead of these
                photographs. Untick "In the home page hero" on
                {{ heroMediaCount === 1 ? 'it' : 'them' }} to show these again.
            </p>

            <PortalPanel
                v-for="area in areas"
                :key="area.slug"
                :title="`${area.number}. ${area.title}`"
            >
                <div class="grid gap-6 lg:grid-cols-[22rem_minmax(0,1fr)]">
                    <figure>
                        <img
                            :src="area.image.src"
                            :alt="area.image.alt"
                            class="aspect-[16/10] w-full border border-border object-cover"
                        />
                        <figcaption
                            class="mt-2 text-[0.95rem] text-muted-foreground"
                        >
                            {{
                                isReplaced(area.slug)
                                    ? 'Replaced in the admin area.'
                                    : 'The original photograph.'
                            }}
                        </figcaption>
                    </figure>

                    <form
                        class="grid content-start gap-5"
                        @submit.prevent="save(area.slug)"
                    >
                        <AdminField
                            :id="`photo-${area.slug}`"
                            label="New photograph"
                            note="(JPG, PNG or WebP, up to 6 MB). A wide, landscape photograph works best."
                            :error="forms[area.slug].errors.photo"
                        >
                            <input
                                :id="`photo-${area.slug}`"
                                type="file"
                                accept="image/*"
                                class="portal-input"
                                @change="pick(area.slug, $event)"
                            />
                        </AdminField>
                        <AdminField
                            :id="`alt-${area.slug}`"
                            label="Describe the photograph"
                            hint="For visitors who cannot see it, for example: A speaker addressing participants at a CHICD research event."
                            :error="forms[area.slug].errors.alt"
                        >
                            <input
                                :id="`alt-${area.slug}`"
                                v-model="forms[area.slug].alt"
                                type="text"
                                maxlength="200"
                                class="portal-input"
                            />
                        </AdminField>
                        <div class="flex flex-wrap gap-3">
                            <SiteButton
                                type="submit"
                                :disabled="forms[area.slug].processing"
                            >
                                <Spinner v-if="forms[area.slug].processing" />
                                <ImageUp v-else />
                                Replace photograph
                            </SiteButton>
                            <SiteButton
                                v-if="isReplaced(area.slug)"
                                type="button"
                                variant="outline"
                                @click="restore(area.slug, area.title)"
                            >
                                <RotateCcw />
                                Use the original
                            </SiteButton>
                        </div>
                    </form>
                </div>
            </PortalPanel>
        </div>
    </div>
</template>
