<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ChartNoAxesColumn, Eye, EyeOff, RefreshCw } from '@lucide/vue';
import { computed, ref } from 'vue';
import AdminField from '@/components/admin/AdminField.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import PortalPanel from '@/components/staff/PortalPanel.vue';
import StatusBadge from '@/components/staff/StatusBadge.vue';
import { Spinner } from '@/components/ui/spinner';
import { usePermissions } from '@/composables/usePermissions';
import { destroy, index, store, update } from '@/routes/admin/statistics';
import type {
    AdminOrganisationStatistic,
    StatisticSourceOption,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Organisational statistics', href: index() }],
    },
});

const props = defineProps<{
    statistics: AdminOrganisationStatistic[];
    /** Website records a figure can be counted from. */
    sources: StatisticSourceOption[];
}>();

const { can } = usePermissions();

/** Only administrators who can publish show, hide or change live figures. */
const canPublish = computed(() => can('website.publish'));

const canChange = (statistic: AdminOrganisationStatistic): boolean =>
    canPublish.value || !statistic.is_visible;

const form = useForm({
    value: '',
    source: '',
    unit: '',
    label: '',
    sort_order: 0,
    is_visible: true,
});

const editing = ref<AdminOrganisationStatistic | null>(null);

const isCounted = computed({
    get: () => form.source !== '',
    set: (counted: boolean) => {
        form.source = counted ? (props.sources[0]?.value ?? '') : '';
    },
});

const chosenSource = computed(() =>
    props.sources.find((source) => source.value === form.source),
);

const edit = (statistic: AdminOrganisationStatistic): void => {
    editing.value = statistic;
    form.clearErrors();
    form.value = statistic.entered_value ?? '';
    form.source = statistic.source ?? '';
    form.unit = statistic.unit ?? '';
    form.label = statistic.label;
    form.sort_order = statistic.sort_order;
    form.is_visible = statistic.is_visible;
};

const stopEditing = (): void => {
    editing.value = null;
    form.reset();
    form.clearErrors();
};

const save = (): void => {
    const options = { preserveScroll: true, onSuccess: stopEditing };

    if (editing.value) {
        form.put(update.url(editing.value.id), options);
    } else {
        form.post(store.url(), options);
    }
};

const setVisible = (
    statistic: AdminOrganisationStatistic,
    isVisible: boolean,
): void => {
    router.put(
        update.url(statistic.id),
        {
            value: statistic.entered_value,
            source: statistic.source,
            unit: statistic.unit,
            label: statistic.label,
            sort_order: statistic.sort_order,
            is_visible: isVisible,
        },
        { preserveScroll: true },
    );
};

const remove = (statistic: AdminOrganisationStatistic): void => {
    if (
        !window.confirm(
            `Remove "${statistic.label}"? To keep it for later, hide it instead.`,
        )
    ) {
        return;
    }

    router.delete(destroy.url(statistic.id), { preserveScroll: true });
};
</script>

<template>
    <Head title="Organisational statistics" />

    <div>
        <PortalPageHeader eyebrow="Admin" title="Organisational statistics">
            <p>
                The figures in the "CHICD at a glance" strip on the home page.
                Figures CHICD reports, such as beneficiaries or communities
                reached, are entered here. Figures the website can count, such
                as programmes, update by themselves. To show how many volunteers
                CHICD has, add a counted figure and choose "Active volunteers":
                it counts the active staff portal accounts in the Volunteers
                category, so it stays up to date as volunteers join or leave.
            </p>
            <p v-if="!canPublish">
                You can add figures and change hidden ones. An administrator who
                can publish shows them on the home page.
            </p>
        </PortalPageHeader>

        <div class="portal-container space-y-10 py-8 sm:py-10">
            <PortalPanel
                :title="editing ? 'Edit figure' : 'Add a figure'"
                :icon="ChartNoAxesColumn"
            >
                <template #description>
                    Four visible figures fit one row on a wide screen.
                </template>
                <form class="grid gap-5 sm:grid-cols-3" @submit.prevent="save">
                    <fieldset class="space-y-2 sm:col-span-3">
                        <legend class="portal-label-text">
                            How the figure is set
                        </legend>
                        <label class="flex items-center gap-2">
                            <input
                                v-model="isCounted"
                                type="radio"
                                :value="false"
                            />
                            Entered here, and updated when CHICD reports a new
                            figure
                        </label>
                        <label class="flex items-center gap-2">
                            <input
                                v-model="isCounted"
                                type="radio"
                                :value="true"
                            />
                            Counted automatically from the website's records
                        </label>
                    </fieldset>

                    <AdminField
                        v-if="isCounted"
                        id="statistic-source"
                        label="What to count"
                        :hint="
                            chosenSource
                                ? `Currently ${chosenSource.count}.`
                                : undefined
                        "
                        :error="form.errors.source"
                        class="sm:col-span-2"
                    >
                        <select
                            id="statistic-source"
                            v-model="form.source"
                            class="portal-input"
                        >
                            <option
                                v-for="source in sources"
                                :key="source.value"
                                :value="source.value"
                            >
                                {{ source.label }}
                            </option>
                        </select>
                    </AdminField>
                    <AdminField
                        v-else
                        id="statistic-value"
                        label="Figure"
                        hint="For example 12 or 1,500+."
                        :error="form.errors.value"
                    >
                        <input
                            id="statistic-value"
                            v-model="form.value"
                            type="text"
                            required
                            maxlength="20"
                            class="portal-input"
                        />
                    </AdminField>
                    <AdminField
                        id="statistic-unit"
                        label="Unit"
                        note="(optional)"
                        hint="Shown beside the figure, such as communities."
                        :error="form.errors.unit"
                    >
                        <input
                            id="statistic-unit"
                            v-model="form.unit"
                            type="text"
                            maxlength="40"
                            class="portal-input"
                        />
                    </AdminField>
                    <AdminField
                        v-if="!isCounted"
                        id="statistic-order"
                        label="Position"
                        hint="Lower numbers come first."
                        :error="form.errors.sort_order"
                    >
                        <input
                            id="statistic-order"
                            v-model="form.sort_order"
                            type="number"
                            min="0"
                            max="999"
                            class="portal-input tabular-nums"
                        />
                    </AdminField>
                    <AdminField
                        id="statistic-label"
                        label="What it counts"
                        hint="The sentence shown under the figure."
                        :error="form.errors.label"
                        class="sm:col-span-2"
                    >
                        <input
                            id="statistic-label"
                            v-model="form.label"
                            type="text"
                            required
                            maxlength="200"
                            class="portal-input"
                        />
                    </AdminField>
                    <AdminField
                        v-if="isCounted"
                        id="statistic-order-counted"
                        label="Position"
                        hint="Lower numbers come first."
                        :error="form.errors.sort_order"
                    >
                        <input
                            id="statistic-order-counted"
                            v-model="form.sort_order"
                            type="number"
                            min="0"
                            max="999"
                            class="portal-input tabular-nums"
                        />
                    </AdminField>
                    <label
                        v-if="canPublish"
                        class="flex items-center gap-2 sm:col-span-3"
                    >
                        <input v-model="form.is_visible" type="checkbox" />
                        Show on the home page
                    </label>
                    <p
                        v-else-if="!editing"
                        class="text-[0.95rem] text-muted-foreground sm:col-span-3"
                    >
                        The figure is saved hidden until an administrator who
                        can publish shows it.
                    </p>
                    <div class="flex gap-2 sm:col-span-3">
                        <SiteButton type="submit" :disabled="form.processing">
                            <Spinner v-if="form.processing" />
                            {{ editing ? 'Save figure' : 'Add figure' }}
                        </SiteButton>
                        <SiteButton
                            v-if="editing"
                            type="button"
                            variant="outline"
                            @click="stopEditing"
                        >
                            Cancel
                        </SiteButton>
                    </div>
                </form>
            </PortalPanel>

            <section class="space-y-3">
                <h2 class="font-heading text-2xl font-bold">Figures</h2>
                <ul
                    v-if="statistics.length"
                    class="divide-y divide-border border-y border-border bg-card"
                >
                    <li
                        v-for="statistic in statistics"
                        :key="statistic.id"
                        class="flex flex-wrap items-start gap-x-4 gap-y-2 px-4 py-4"
                        :class="{ 'opacity-70': !statistic.is_visible }"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-baseline gap-x-2">
                                <span
                                    class="font-display text-3xl font-extrabold text-brand-700 dark:text-brand-200"
                                    >{{ statistic.value }}</span
                                >
                                <span
                                    v-if="statistic.unit"
                                    class="font-display font-bold tracking-[0.06em] text-sun-600 uppercase"
                                    >{{ statistic.unit }}</span
                                >
                            </p>
                            <p class="text-[0.98rem]">{{ statistic.label }}</p>
                            <p
                                class="mt-1 flex flex-wrap items-center gap-2 text-[0.9rem] text-muted-foreground"
                            >
                                <StatusBadge
                                    :status="
                                        statistic.is_visible
                                            ? 'approved'
                                            : 'cancelled'
                                    "
                                    :label="
                                        statistic.is_visible
                                            ? 'Shown'
                                            : 'Hidden'
                                    "
                                />
                                <span
                                    v-if="statistic.source_label"
                                    class="inline-flex items-center gap-1"
                                >
                                    <RefreshCw class="size-3.5" />
                                    Counted automatically:
                                    {{ statistic.source_label }}
                                </span>
                                <span v-else>Entered by an administrator</span>
                            </p>
                        </div>
                        <span
                            v-if="!canChange(statistic)"
                            class="text-[0.9rem] text-muted-foreground"
                        >
                            On the home page: only administrators who can
                            publish can change it.
                        </span>
                        <span v-else class="flex flex-wrap gap-4">
                            <button
                                v-if="canPublish"
                                type="button"
                                class="inline-flex items-center gap-1.5 font-semibold text-brand-700 hover:underline dark:text-brand-200"
                                @click="
                                    setVisible(statistic, !statistic.is_visible)
                                "
                            >
                                <template v-if="statistic.is_visible">
                                    <EyeOff class="size-4" /> Hide
                                </template>
                                <template v-else>
                                    <Eye class="size-4" /> Show
                                </template>
                            </button>
                            <button
                                type="button"
                                class="font-semibold text-brand-700 hover:underline dark:text-brand-200"
                                @click="edit(statistic)"
                            >
                                Edit
                            </button>
                            <button
                                type="button"
                                class="font-semibold text-destructive hover:underline"
                                @click="remove(statistic)"
                            >
                                Remove
                            </button>
                        </span>
                    </li>
                </ul>
                <p v-else class="text-muted-foreground">
                    No figures. The "at a glance" strip is hidden until one is
                    added.
                </p>
            </section>
        </div>
    </div>
</template>
