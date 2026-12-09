<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { X } from '@lucide/vue';
import { computed, onBeforeUnmount } from 'vue';
import AdminField from '@/components/admin/AdminField.vue';
import AdminFormActions from '@/components/admin/AdminFormActions.vue';
import AdminImageField from '@/components/admin/AdminImageField.vue';
import AdminPublishedField from '@/components/admin/AdminPublishedField.vue';
import InputError from '@/components/InputError.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import { index, store, update } from '@/routes/admin/gallery';
import type { AdminMediaItem, Option } from '@/types';

type Upload = {
    file: File;
    preview: string;
    alt_text: string;
    caption: string;
};

const props = defineProps<{
    item: AdminMediaItem | null;
    /** The "Show under" choices: the gallery alone and each programme. */
    placements: Option[];
    /** The choice to start with. */
    under: string;
    /** The largest upload the server accepts, in bytes; 0 for no limit. */
    maxUploadBytes: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Media gallery', href: index() },
            { title: 'Item', href: '#' },
        ],
    },
});

const flagshipPlacements = ['surl', 'safe-housing'];

const isNew = computed(() => props.item === null);

const form = useForm({
    type: props.item?.type ?? 'photo',
    items: [] as Upload[],
    file: null as File | null,
    poster: null as File | null,
    caption: props.item?.caption ?? '',
    alt_text: props.item?.alt_text ?? '',
    show_under: props.placements.some((option) => option.value === props.under)
        ? props.under
        : '',
    show_in_gallery: props.item?.show_in_gallery ?? true,
    is_cover: props.item?.is_cover ?? false,
    show_in_hero: props.item?.show_in_hero ?? false,
    is_published: props.item?.is_published ?? true,
});

const isVideo = computed(() => form.type === 'video');
const isUnderProgramme = computed(() => form.show_under !== '');
const canBeCover = computed(
    () => !isVideo.value && flagshipPlacements.includes(form.show_under),
);
const placementName = computed(
    () =>
        props.placements.find((option) => option.value === form.show_under)
            ?.label ?? '',
);

const errorFor = (
    index: number,
    field: 'file' | 'alt_text',
): string | undefined =>
    (form.errors as Record<string, string | undefined>)[
        `items.${index}.${field}`
    ];

function addFiles(event: Event): void {
    const input = event.target as HTMLInputElement;
    const chosen = Array.from(input.files ?? []);

    const uploads = chosen.map((file) => ({
        file,
        preview: URL.createObjectURL(file),
        alt_text: '',
        caption: '',
    }));

    form.items = isVideo.value
        ? uploads.slice(0, 1)
        : [...form.items, ...uploads];
    input.value = '';
}

function removeUpload(upload: Upload): void {
    URL.revokeObjectURL(upload.preview);
    form.items = form.items.filter((item) => item !== upload);
}

function changeType(): void {
    form.items.forEach((upload) => URL.revokeObjectURL(upload.preview));
    form.items = [];
    form.clearErrors();
}

function pickReplacement(event: Event): void {
    form.file = (event.target as HTMLInputElement).files?.[0] ?? null;
}

onBeforeUnmount(() => {
    form.items.forEach((upload) => URL.revokeObjectURL(upload.preview));
});

const shared = (data: {
    show_under: string;
    show_in_gallery: boolean;
    is_cover: boolean;
    show_in_hero: boolean;
    is_published: boolean;
    poster: File | null;
}) => ({
    show_under: data.show_under,
    show_in_gallery: data.show_in_gallery,
    is_cover: canBeCover.value && data.is_cover,
    show_in_hero: data.show_in_hero,
    is_published: data.is_published,
    poster: isVideo.value ? data.poster : null,
});

const megabytes = (bytes: number): string =>
    `${(bytes / 1024 / 1024).toFixed(1).replace(/\.0$/, '')} MB`;

/**
 * PHP throws away a request bigger than its limit, so stop before sending
 * one and say how to fit it in.
 */
function fitsUploadLimit(): boolean {
    if (!props.maxUploadBytes) {
        return true;
    }

    const files = [
        ...form.items.map((upload) => upload.file),
        form.file,
        isVideo.value ? form.poster : null,
    ].filter((file): file is File => file !== null);
    const total = files.reduce((sum, file) => sum + file.size, 0);

    // Leave room for the form's text fields and multipart overhead.
    if (total <= props.maxUploadBytes * 0.95) {
        return true;
    }

    const message =
        files.length > 1
            ? `These files add up to ${megabytes(total)}, but the server accepts ${megabytes(props.maxUploadBytes)} at a time. Remove some and add them in a second go.`
            : `This file is ${megabytes(total)}, but the server accepts ${megabytes(props.maxUploadBytes)} at a time. Choose a smaller file.`;

    form.setError(props.item ? 'file' : 'items', message);

    return false;
}

function submit(): void {
    form.clearErrors('items', 'file');

    if (!fitsUploadLimit()) {
        return;
    }

    if (props.item) {
        // Files only travel in a POST, so the update is sent as a spoofed PUT.
        form.transform((data) => ({
            ...shared(data),
            file: data.file,
            caption: data.caption,
            alt_text: data.alt_text,
            _method: 'put',
        })).post(update.url(props.item.id));

        return;
    }

    form.transform((data) => ({
        ...shared(data),
        type: data.type,
        items: data.items.map((upload) => ({
            file: upload.file,
            alt_text: upload.alt_text,
            caption: upload.caption,
        })),
    })).post(store.url());
}
</script>

<template>
    <Head :title="isNew ? 'Add photos or a video' : 'Edit gallery item'" />

    <div>
        <PortalPageHeader
            eyebrow="Admin · Media gallery"
            :title="isNew ? 'Add photos or a video' : 'Edit gallery item'"
        />

        <div class="portal-container py-8 sm:py-10">
            <PortalPanel>
                <form class="grid max-w-3xl gap-6" @submit.prevent="submit">
                    <AdminField
                        id="show_under"
                        label="Show under"
                        hint="Where on the website it appears. Photos under a programme appear on that programme's page."
                        :error="form.errors.show_under"
                    >
                        <select
                            id="show_under"
                            v-model="form.show_under"
                            class="portal-input"
                        >
                            <option
                                v-for="placement in placements"
                                :key="placement.value"
                                :value="placement.value"
                            >
                                {{ placement.label }}
                            </option>
                        </select>
                    </AdminField>

                    <fieldset v-if="isNew" class="space-y-2">
                        <legend class="portal-label-text">Type</legend>
                        <div class="flex flex-wrap gap-6">
                            <label class="flex items-center gap-2">
                                <input
                                    v-model="form.type"
                                    type="radio"
                                    value="photo"
                                    @change="changeType"
                                />
                                Photographs
                            </label>
                            <label class="flex items-center gap-2">
                                <input
                                    v-model="form.type"
                                    type="radio"
                                    value="video"
                                    @change="changeType"
                                />
                                Video
                            </label>
                        </div>
                    </fieldset>

                    <template v-if="isNew">
                        <AdminField
                            id="files"
                            :label="isVideo ? 'Video file' : 'Photographs'"
                            :note="
                                isVideo
                                    ? '(MP4 or WebM, up to 50 MB)'
                                    : '(JPG, PNG or WebP, up to 8 MB each; up to 20 at a time)'
                            "
                            :error="form.errors.items"
                        >
                            <input
                                id="files"
                                :key="form.type"
                                type="file"
                                :multiple="!isVideo"
                                :accept="
                                    isVideo ? 'video/mp4,video/webm' : 'image/*'
                                "
                                class="portal-input"
                                :aria-invalid="!!form.errors.items"
                                @change="addFiles"
                            />
                        </AdminField>

                        <ol v-if="form.items.length" class="space-y-4">
                            <li
                                v-for="(upload, index) in form.items"
                                :key="upload.preview"
                                class="grid gap-4 border border-border p-4 sm:grid-cols-[8rem_1fr_auto]"
                            >
                                <img
                                    v-if="!isVideo"
                                    :src="upload.preview"
                                    alt=""
                                    class="aspect-[4/3] w-32 border border-border object-cover"
                                />
                                <video
                                    v-else
                                    :src="upload.preview"
                                    muted
                                    preload="metadata"
                                    class="aspect-[4/3] w-32 border border-border object-cover"
                                />
                                <div class="grid gap-3">
                                    <AdminField
                                        :id="`alt-${index}`"
                                        :label="
                                            isVideo
                                                ? 'Description'
                                                : 'Photograph description'
                                        "
                                        :note="
                                            isVideo ? '(optional)' : undefined
                                        "
                                        :error="errorFor(index, 'alt_text')"
                                    >
                                        <input
                                            :id="`alt-${index}`"
                                            v-model="upload.alt_text"
                                            type="text"
                                            maxlength="200"
                                            placeholder="What it shows, for people using screen readers"
                                            class="portal-input"
                                        />
                                    </AdminField>
                                    <AdminField
                                        :id="`caption-${index}`"
                                        label="Caption"
                                        note="(optional)"
                                    >
                                        <input
                                            :id="`caption-${index}`"
                                            v-model="upload.caption"
                                            type="text"
                                            maxlength="200"
                                            class="portal-input"
                                        />
                                    </AdminField>
                                    <InputError
                                        :message="errorFor(index, 'file')"
                                    />
                                </div>
                                <button
                                    type="button"
                                    class="self-start rounded-full p-1 hover:bg-secondary"
                                    :aria-label="`Remove ${upload.file.name}`"
                                    @click="removeUpload(upload)"
                                >
                                    <X class="size-4" />
                                </button>
                            </li>
                        </ol>
                    </template>

                    <template v-else-if="item">
                        <div class="max-w-md">
                            <img
                                v-if="item.type === 'photo'"
                                :src="item.url"
                                :alt="item.alt"
                                class="border border-border"
                            />
                            <video
                                v-else
                                :src="item.url"
                                :poster="item.poster_url ?? undefined"
                                controls
                                preload="metadata"
                                class="w-full border border-border"
                            />
                        </div>
                        <AdminField
                            id="file"
                            :label="
                                item.type === 'photo'
                                    ? 'Replace the photograph'
                                    : 'Replace the video'
                            "
                            :note="
                                item.type === 'photo'
                                    ? '(optional: JPG, PNG or WebP, up to 8 MB)'
                                    : '(optional: MP4 or WebM, up to 50 MB)'
                            "
                            hint="It keeps its place, caption and settings."
                            :error="form.errors.file"
                        >
                            <input
                                id="file"
                                type="file"
                                :accept="
                                    item.type === 'photo'
                                        ? 'image/*'
                                        : 'video/mp4,video/webm'
                                "
                                class="portal-input"
                                @change="pickReplacement"
                            />
                        </AdminField>
                        <AdminField
                            id="alt_text"
                            :label="
                                isVideo
                                    ? 'Description'
                                    : 'Photograph description'
                            "
                            :note="isVideo ? '(optional)' : undefined"
                            hint="Describe what it shows for people using screen readers."
                            :error="form.errors.alt_text"
                        >
                            <input
                                id="alt_text"
                                v-model="form.alt_text"
                                type="text"
                                maxlength="200"
                                class="portal-input"
                                :aria-invalid="!!form.errors.alt_text"
                            />
                        </AdminField>
                        <AdminField
                            id="caption"
                            label="Caption"
                            note="(optional)"
                            hint="Shown beneath it."
                            :error="form.errors.caption"
                        >
                            <input
                                id="caption"
                                v-model="form.caption"
                                type="text"
                                maxlength="200"
                                class="portal-input"
                            />
                        </AdminField>
                    </template>

                    <AdminImageField
                        v-if="isVideo"
                        id="poster"
                        v-model="form.poster"
                        label="Poster image"
                        note="(optional, up to 4 MB). Shown before the video plays."
                        :current-url="item?.poster_url"
                        :error="form.errors.poster"
                    />

                    <fieldset class="space-y-3">
                        <legend class="portal-label-text">Also show</legend>
                        <label
                            v-if="isUnderProgramme"
                            class="flex items-start gap-3"
                        >
                            <input
                                v-model="form.show_in_gallery"
                                type="checkbox"
                                class="mt-1"
                            />
                            <span>
                                <span class="font-semibold"
                                    >In the Media Gallery</span
                                >
                                <span
                                    class="block text-[0.95rem] text-muted-foreground"
                                    >As well as on the
                                    {{ placementName }} page.</span
                                >
                            </span>
                        </label>
                        <label v-if="canBeCover" class="flex items-start gap-3">
                            <input
                                v-model="form.is_cover"
                                type="checkbox"
                                class="mt-1"
                            />
                            <span>
                                <span class="font-semibold"
                                    >As the main photograph of the
                                    {{ placementName }} page</span
                                >
                                <span
                                    class="block text-[0.95rem] text-muted-foreground"
                                    >Shown at the top of the page and on the
                                    programme's card on the home page and Our
                                    Work. It replaces the current main
                                    photograph.<template
                                        v-if="isNew && form.items.length > 1"
                                    >
                                        The first photograph above is
                                        used.</template
                                    ></span
                                >
                            </span>
                        </label>
                        <label class="flex items-start gap-3">
                            <input
                                v-model="form.show_in_hero"
                                type="checkbox"
                                class="mt-1"
                            />
                            <span>
                                <span class="font-semibold"
                                    >In the home page hero</span
                                >
                                <span
                                    class="block text-[0.95rem] text-muted-foreground"
                                    >Hero items take turns at the top of the
                                    home page. Landscape photographs and short,
                                    silent videos work best.</span
                                >
                            </span>
                        </label>
                    </fieldset>

                    <AdminPublishedField
                        v-model="form.is_published"
                        description="Untick to hide it from visitors without deleting it. You can publish it again at any time."
                    />

                    <AdminFormActions
                        :submit-label="
                            isNew
                                ? form.items.length > 1
                                    ? `Add ${form.items.length} photos`
                                    : 'Add'
                                : 'Save changes'
                        "
                        :cancel-href="
                            index.url(
                                form.show_under
                                    ? { query: { under: form.show_under } }
                                    : undefined,
                            )
                        "
                        :processing="form.processing"
                        :progress="form.progress"
                    />
                </form>
            </PortalPanel>
        </div>
    </div>
</template>
