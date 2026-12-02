<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import AdminField from '@/components/admin/AdminField.vue';
import InputError from '@/components/InputError.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { workingHours } from '@/routes/admin/staff';
import {
    destroy as destroyException,
    store as storeException,
} from '@/routes/admin/staff/schedule-exceptions';
import type {
    AdminStaffMember,
    ScheduleException,
    WeeklySchedule,
} from '@/types';

const props = defineProps<{
    member: AdminStaffMember | null;
    organisationSchedule: WeeklySchedule;
    today: string;
}>();

const open = defineModel<boolean>('open', { required: true });

const dayNames = [
    'Monday',
    'Tuesday',
    'Wednesday',
    'Thursday',
    'Friday',
    'Saturday',
    'Sunday',
];

type DayHours = { works: boolean; start: string; end: string };

const daysFrom = (schedule: WeeklySchedule): Record<number, DayHours> => {
    const days: Record<number, DayHours> = {};

    for (let day = 1; day <= 7; day++) {
        const hours = schedule[day];
        days[day] = {
            works: hours !== null && hours !== undefined,
            start: hours?.start ?? '08:00',
            end: hours?.end ?? '17:00',
        };
    }

    return days;
};

const form = useForm({
    uses_organisation_hours: true,
    days: daysFrom(props.organisationSchedule),
});

const exceptionForm = useForm({
    date: '',
    is_day_off: false,
    starts_at: '08:00',
    ends_at: '17:00',
    note: '',
});

watch(open, (isOpen) => {
    if (!isOpen || !props.member) {
        return;
    }

    form.clearErrors();
    form.defaults({
        uses_organisation_hours: !props.member.has_own_hours,
        days: daysFrom(props.member.weekly_schedule),
    });
    form.reset();
    exceptionForm.reset();
    exceptionForm.clearErrors();
    exceptionForm.date = props.today;
});

/** The organisation's hours in words, for the "use organisation hours" option. */
const organisationSummary = computed(() =>
    Object.entries(props.organisationSchedule)
        .filter(([, hours]) => hours)
        .map(
            ([day, hours]) =>
                `${dayNames[Number(day) - 1].slice(0, 3)} ${hours?.start}–${hours?.end}`,
        )
        .join(', '),
);

const dayError = (day: number): string | undefined => {
    const errors = form.errors as Record<string, string | undefined>;

    return errors[`days.${day}.start`] ?? errors[`days.${day}.end`];
};

const save = (): void => {
    if (!props.member) {
        return;
    }

    form.put(workingHours.url(props.member.id), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
};

const addException = (): void => {
    if (!props.member) {
        return;
    }

    exceptionForm.post(storeException.url(props.member.id), {
        preserveScroll: true,
        onSuccess: () => exceptionForm.reset('note'),
    });
};

const removeException = (exception: ScheduleException): void => {
    if (!props.member) {
        return;
    }

    router.delete(
        destroyException.url({
            user: props.member.id,
            workScheduleException: exception.id,
        }),
        { preserveScroll: true },
    );
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
            <div v-if="member" class="space-y-8">
                <DialogHeader>
                    <DialogTitle class="font-heading text-xl">
                        {{ member.name }}'s working hours
                    </DialogTitle>
                    <DialogDescription>
                        Lateness and absence are worked out from these hours:
                        starting after the start time (plus the grace period) is
                        late, and a working day with no record or approved leave
                        is an absence.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="save">
                    <fieldset class="space-y-2">
                        <legend class="portal-label-text">Weekly hours</legend>
                        <label class="flex items-start gap-3">
                            <input
                                v-model="form.uses_organisation_hours"
                                type="radio"
                                :value="true"
                                class="mt-1"
                            />
                            <span>
                                <span class="font-semibold"
                                    >The organisation's hours</span
                                >
                                <span
                                    class="block text-[0.95rem] text-muted-foreground"
                                    >{{ organisationSummary }}</span
                                >
                            </span>
                        </label>
                        <label class="flex items-start gap-3">
                            <input
                                v-model="form.uses_organisation_hours"
                                type="radio"
                                :value="false"
                                class="mt-1"
                            />
                            <span class="font-semibold"
                                >Their own hours (for shifts or a different
                                schedule)</span
                            >
                        </label>
                    </fieldset>

                    <div
                        v-if="!form.uses_organisation_hours"
                        class="divide-y divide-border border-y border-border"
                    >
                        <div
                            v-for="(name, index) in dayNames"
                            :key="name"
                            class="py-2"
                        >
                            <div
                                class="grid grid-cols-[8rem_1fr] items-center gap-3 sm:grid-cols-[9rem_1fr_1fr]"
                            >
                                <label class="flex items-center gap-2">
                                    <input
                                        v-model="form.days[index + 1].works"
                                        type="checkbox"
                                    />
                                    <span class="font-semibold">{{
                                        name
                                    }}</span>
                                </label>
                                <template v-if="form.days[index + 1].works">
                                    <label class="flex items-center gap-2">
                                        <span class="sr-only"
                                            >{{ name }} start time</span
                                        >
                                        <input
                                            v-model="form.days[index + 1].start"
                                            type="time"
                                            class="portal-input py-1.5"
                                        />
                                    </label>
                                    <label
                                        class="col-start-2 flex items-center gap-2 sm:col-start-auto"
                                    >
                                        <span class="sr-only"
                                            >{{ name }} closing time</span
                                        >
                                        <span
                                            class="text-muted-foreground"
                                            aria-hidden="true"
                                            >to</span
                                        >
                                        <input
                                            v-model="form.days[index + 1].end"
                                            type="time"
                                            class="portal-input py-1.5"
                                        />
                                    </label>
                                </template>
                                <span v-else class="text-muted-foreground"
                                    >Not worked</span
                                >
                            </div>
                            <InputError :message="dayError(index + 1)" />
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <SiteButton type="submit" :disabled="form.processing">
                            <Spinner v-if="form.processing" />
                            Save weekly hours
                        </SiteButton>
                    </div>
                </form>

                <section class="space-y-4">
                    <div>
                        <h3 class="font-heading text-lg font-bold">
                            Changes for single days
                        </h3>
                        <p class="text-[0.95rem] text-muted-foreground">
                            A changed shift, an extra working day or a day off.
                            They replace the weekly hours on that day only.
                        </p>
                    </div>

                    <form
                        class="grid gap-4 sm:grid-cols-2"
                        @submit.prevent="addException"
                    >
                        <AdminField
                            id="exception-date"
                            label="Date"
                            :error="exceptionForm.errors.date"
                        >
                            <input
                                id="exception-date"
                                v-model="exceptionForm.date"
                                type="date"
                                required
                                class="portal-input"
                            />
                        </AdminField>
                        <fieldset class="flex items-end gap-5 pb-2">
                            <legend class="sr-only">Hours on the day</legend>
                            <label class="flex items-center gap-2">
                                <input
                                    v-model="exceptionForm.is_day_off"
                                    type="radio"
                                    :value="false"
                                />
                                Different hours
                            </label>
                            <label class="flex items-center gap-2">
                                <input
                                    v-model="exceptionForm.is_day_off"
                                    type="radio"
                                    :value="true"
                                />
                                Day off
                            </label>
                        </fieldset>
                        <template v-if="!exceptionForm.is_day_off">
                            <AdminField
                                id="exception-start"
                                label="Start"
                                :error="exceptionForm.errors.starts_at"
                            >
                                <input
                                    id="exception-start"
                                    v-model="exceptionForm.starts_at"
                                    type="time"
                                    required
                                    class="portal-input"
                                />
                            </AdminField>
                            <AdminField
                                id="exception-end"
                                label="Closing time"
                                :error="exceptionForm.errors.ends_at"
                            >
                                <input
                                    id="exception-end"
                                    v-model="exceptionForm.ends_at"
                                    type="time"
                                    required
                                    class="portal-input"
                                />
                            </AdminField>
                        </template>
                        <AdminField
                            id="exception-note"
                            label="Note"
                            note="(optional)"
                            class="sm:col-span-2"
                            :error="exceptionForm.errors.note"
                        >
                            <input
                                id="exception-note"
                                v-model="exceptionForm.note"
                                type="text"
                                placeholder="For example, evening shift"
                                class="portal-input"
                            />
                        </AdminField>
                        <div class="sm:col-span-2">
                            <SiteButton
                                type="submit"
                                variant="outline"
                                :disabled="exceptionForm.processing"
                            >
                                Save this day
                            </SiteButton>
                        </div>
                    </form>

                    <ul
                        v-if="member.schedule_exceptions?.length"
                        class="divide-y divide-border border-y border-border"
                    >
                        <li
                            v-for="exception in member.schedule_exceptions"
                            :key="exception.id"
                            class="flex flex-wrap items-center gap-x-4 gap-y-1 py-2"
                        >
                            <span class="w-32 tabular-nums">{{
                                exception.label
                            }}</span>
                            <span class="font-semibold">{{
                                exception.hours ?? 'Day off'
                            }}</span>
                            <span
                                v-if="exception.note"
                                class="text-muted-foreground"
                                >{{ exception.note }}</span
                            >
                            <button
                                type="button"
                                class="ml-auto font-semibold text-destructive hover:underline"
                                @click="removeException(exception)"
                            >
                                Remove
                            </button>
                        </li>
                    </ul>
                    <p v-else class="text-muted-foreground">
                        No changes for single days in the last month or ahead.
                    </p>
                </section>
            </div>
        </DialogContent>
    </Dialog>
</template>
