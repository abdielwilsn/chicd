<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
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
import { salary } from '@/routes/admin/staff';
import type { AdminStaffMember, DeductionType, Option } from '@/types';

const props = defineProps<{
    member: AdminStaffMember | null;
    deductionTypes: DeductionType[];
    deductionMethods: Option[];
}>();

const open = defineModel<boolean>('open', { required: true });

type DeductionRow = {
    deduction_type_id: number;
    method: string;
    value: string;
};

const form = useForm({
    monthly_salary: '',
    deductions: [] as DeductionRow[],
});

watch(open, (isOpen) => {
    if (!isOpen || !props.member) {
        return;
    }

    const member = props.member;
    form.clearErrors();
    form.defaults({
        monthly_salary:
            member.monthly_salary === null ||
            member.monthly_salary === undefined
                ? ''
                : String(member.monthly_salary),
        deductions: props.deductionTypes.map((type) => {
            const setup = member.deductions?.find(
                (deduction) => deduction.deduction_type_id === type.id,
            );

            return {
                deduction_type_id: type.id,
                method: setup?.method ?? '',
                value: setup?.value ?? '',
            };
        }),
    });
    form.reset();
});

/** The salary in naira as a number, for the preview. */
const salaryAmount = computed(() => Number(form.monthly_salary) || 0);

const naira = (amount: number): string =>
    `₦${amount.toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

/** What a deduction comes to each month, for the preview. */
const monthlyAmount = (row: DeductionRow): number => {
    const value = Number(row.value) || 0;

    if (row.method === 'percentage') {
        return Math.round(salaryAmount.value * value) / 100;
    }

    return row.method === 'fixed' ? value : 0;
};

const totalDeductions = computed(() =>
    form.deductions.reduce((total, row) => total + monthlyAmount(row), 0),
);

const typeName = (id: number): string =>
    props.deductionTypes.find((type) => type.id === id)?.name ?? '';

const isStatutory = (id: number): boolean =>
    props.deductionTypes.find((type) => type.id === id)?.is_statutory ?? false;

/** Custom deductions are Not applicable unless set, so the choice is not repeated. */
const methodsFor = (id: number): Option[] =>
    isStatutory(id)
        ? props.deductionMethods
        : props.deductionMethods.filter(
              (method) => method.value !== 'not_applicable',
          );

const errorFor = (index: number): string | undefined =>
    (form.errors as Record<string, string>)[`deductions.${index}.value`] ??
    (form.errors as Record<string, string>)[`deductions.${index}.method`];

const save = (): void => {
    if (!props.member) {
        return;
    }

    form.put(salary.url(props.member.id), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
            <form v-if="member" class="space-y-6" @submit.prevent="save">
                <DialogHeader>
                    <DialogTitle class="font-heading text-xl">
                        {{ member.name }}'s salary setup
                    </DialogTitle>
                    <DialogDescription>
                        The monthly salary and how each deduction applies to
                        them. Changes apply from the next pay approved; pay
                        already approved keeps what it was approved with.
                    </DialogDescription>
                </DialogHeader>

                <AdminField
                    id="setup-salary"
                    label="Monthly salary (₦)"
                    :error="form.errors.monthly_salary"
                >
                    <input
                        id="setup-salary"
                        v-model="form.monthly_salary"
                        type="number"
                        min="0"
                        step="0.01"
                        placeholder="Not set"
                        class="portal-input max-w-60 tabular-nums"
                    />
                </AdminField>

                <fieldset class="space-y-3">
                    <legend class="portal-label-text">Deductions</legend>
                    <p class="text-[0.95rem] text-muted-foreground">
                        Set PAYE, pension, NHF and health insurance for every
                        staff member, or mark them Not applicable: pay cannot be
                        approved until they are. Percentages are of the monthly
                        salary.
                    </p>
                    <div
                        v-for="(row, index) in form.deductions"
                        :key="row.deduction_type_id"
                        class="grid items-start gap-2 border-t border-border pt-3 sm:grid-cols-[minmax(0,1fr)_14rem_9rem_7rem]"
                    >
                        <label
                            :for="`deduction-method-${row.deduction_type_id}`"
                            class="pt-2 font-semibold"
                        >
                            {{ typeName(row.deduction_type_id) }}
                        </label>
                        <select
                            :id="`deduction-method-${row.deduction_type_id}`"
                            v-model="row.method"
                            class="portal-input"
                        >
                            <option value="">
                                {{
                                    isStatutory(row.deduction_type_id)
                                        ? 'Not set up yet'
                                        : 'Not applicable'
                                }}
                            </option>
                            <option
                                v-for="method in methodsFor(
                                    row.deduction_type_id,
                                )"
                                :key="method.value"
                                :value="method.value"
                            >
                                {{ method.label }}
                            </option>
                        </select>
                        <div>
                            <label
                                :for="`deduction-value-${row.deduction_type_id}`"
                                class="sr-only"
                                >{{ typeName(row.deduction_type_id) }}
                                {{
                                    row.method === 'percentage'
                                        ? 'rate in percent'
                                        : 'amount in naira'
                                }}</label
                            >
                            <input
                                v-if="
                                    row.method === 'percentage' ||
                                    row.method === 'fixed'
                                "
                                :id="`deduction-value-${row.deduction_type_id}`"
                                v-model="row.value"
                                type="number"
                                min="0"
                                :max="
                                    row.method === 'percentage'
                                        ? 100
                                        : undefined
                                "
                                :step="
                                    row.method === 'percentage'
                                        ? '0.001'
                                        : '0.01'
                                "
                                :placeholder="
                                    row.method === 'percentage' ? '%' : '₦'
                                "
                                required
                                class="portal-input tabular-nums"
                            />
                        </div>
                        <p class="pt-2 text-right tabular-nums">
                            {{
                                row.method === 'percentage' ||
                                row.method === 'fixed'
                                    ? naira(monthlyAmount(row))
                                    : '—'
                            }}
                        </p>
                        <InputError
                            class="sm:col-span-4"
                            :message="errorFor(index)"
                        />
                    </div>
                </fieldset>

                <dl
                    class="grid max-w-md grid-cols-2 gap-y-1 border-t-2 border-brand-700 pt-3 text-[0.95rem]"
                >
                    <dt>Total deductions</dt>
                    <dd class="text-right tabular-nums">
                        {{ naira(totalDeductions) }}
                    </dd>
                    <dt class="font-semibold">
                        Net pay before any attendance adjustment
                    </dt>
                    <dd class="text-right font-semibold tabular-nums">
                        {{ naira(salaryAmount - totalDeductions) }}
                    </dd>
                </dl>

                <div class="flex flex-wrap justify-end gap-3">
                    <SiteButton
                        type="button"
                        variant="outline"
                        @click="open = false"
                    >
                        Cancel
                    </SiteButton>
                    <SiteButton type="submit" :disabled="form.processing">
                        <Spinner v-if="form.processing" />
                        Save salary setup
                    </SiteButton>
                </div>
            </form>
        </DialogContent>
    </Dialog>
</template>
