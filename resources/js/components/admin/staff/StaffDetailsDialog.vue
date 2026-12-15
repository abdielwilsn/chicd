<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import AdminField from '@/components/admin/AdminField.vue';
import ColleaguePicker from '@/components/admin/ColleaguePicker.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { usePermissions } from '@/composables/usePermissions';
import { store, update } from '@/routes/admin/staff';
import type { AdminStaffMember, Colleague, Department, Option } from '@/types';

const props = defineProps<{
    /** The staff member to edit, or null to add one. */
    member: AdminStaffMember | null;
    departments: Department[];
    colleagues: Colleague[];
    employmentTypes: Option[];
    staffCategories: Option[];
    roles: (Option & { description: string })[];
    /** The levels the signed-in administrator may give. */
    assignableRoles: string[];
}>();

const open = defineModel<boolean>('open', { required: true });

const { can } = usePermissions();

const form = useForm({
    name: '',
    email: '',
    staff_number: '',
    department_id: null as number | null,
    line_manager_id: null as number | null,
    supervisor_id: null as number | null,
    timesheet_reviewer_id: null as number | null,
    job_title: '',
    employment_type: '' as string,
    staff_category: '' as string,
    employment_started_on: '',
    role: 'staff',
    monthly_salary: '',
});

watch(open, (isOpen) => {
    if (!isOpen) {
        return;
    }

    const member = props.member;
    form.clearErrors();
    form.defaults({
        name: member?.name ?? '',
        email: member?.email ?? '',
        staff_number: member?.staff_number ?? '',
        department_id: member?.department_id ?? null,
        line_manager_id: member?.line_manager_id ?? null,
        supervisor_id: member?.supervisor_id ?? null,
        timesheet_reviewer_id: member?.timesheet_reviewer_id ?? null,
        job_title: member?.job_title ?? '',
        employment_type: member?.employment_type ?? '',
        staff_category: member?.staff_category ?? '',
        employment_started_on: member?.employment_started_on ?? '',
        role: 'staff',
        monthly_salary: '',
    });
    form.reset();
});

/** Units the administrator may place staff in. */
const departmentOptions = computed(() =>
    can('staff.all-units')
        ? props.departments
        : props.departments.filter((department) => department.is_mine),
);

/** Access levels the administrator may give a new account. */
const roleOptions = computed(() =>
    props.roles.filter((role) => props.assignableRoles.includes(role.value)),
);

const save = (): void => {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    };

    if (props.member) {
        form.patch(update.url(props.member.id), options);
    } else {
        form.post(store.url(), options);
    }
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
            <form class="space-y-6" @submit.prevent="save">
                <DialogHeader>
                    <DialogTitle class="font-heading text-xl">
                        {{
                            member
                                ? `${member.name}'s details`
                                : 'Add a staff member'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        <template v-if="member">
                            Their account, unit, reporting lines and employment
                            terms.
                        </template>
                        <template v-else>
                            They are emailed a link to choose their own
                            password. No one else ever sees it. Working hours
                            and approved locations can be set once they are
                            added.
                        </template>
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-5 sm:grid-cols-2">
                    <AdminField
                        id="staff-name"
                        label="Full name"
                        :error="form.errors.name"
                    >
                        <input
                            id="staff-name"
                            v-model="form.name"
                            type="text"
                            required
                            autocomplete="off"
                            class="portal-input"
                            :aria-invalid="!!form.errors.name"
                        />
                    </AdminField>
                    <AdminField
                        id="staff-email"
                        label="Email address"
                        note="(used to sign in)"
                        :error="form.errors.email"
                    >
                        <input
                            id="staff-email"
                            v-model="form.email"
                            type="email"
                            required
                            autocomplete="off"
                            class="portal-input"
                            :aria-invalid="!!form.errors.email"
                        />
                    </AdminField>
                    <AdminField
                        id="staff-number"
                        label="Staff ID"
                        :error="form.errors.staff_number"
                    >
                        <input
                            id="staff-number"
                            v-model="form.staff_number"
                            type="text"
                            autocomplete="off"
                            placeholder="For example, CHICD/024"
                            class="portal-input"
                            :aria-invalid="!!form.errors.staff_number"
                        />
                    </AdminField>
                    <AdminField
                        id="staff-job-title"
                        label="Job title"
                        :error="form.errors.job_title"
                    >
                        <input
                            id="staff-job-title"
                            v-model="form.job_title"
                            type="text"
                            autocomplete="off"
                            class="portal-input"
                        />
                    </AdminField>
                    <AdminField
                        id="staff-department"
                        label="Department or unit"
                        :error="form.errors.department_id"
                    >
                        <select
                            id="staff-department"
                            v-model="form.department_id"
                            class="portal-input"
                            :aria-invalid="!!form.errors.department_id"
                        >
                            <option v-if="can('staff.all-units')" :value="null">
                                No unit
                            </option>
                            <option
                                v-for="department in departmentOptions"
                                :key="department.id"
                                :value="department.id"
                            >
                                {{ department.name }}
                            </option>
                        </select>
                    </AdminField>
                    <AdminField
                        id="staff-category"
                        label="Staff category"
                        :error="form.errors.staff_category"
                    >
                        <select
                            id="staff-category"
                            v-model="form.staff_category"
                            required
                            class="portal-input"
                            :aria-invalid="!!form.errors.staff_category"
                        >
                            <option value="" disabled>Choose a category</option>
                            <option
                                v-for="category in staffCategories"
                                :key="category.value"
                                :value="category.value"
                            >
                                {{ category.label }}
                            </option>
                        </select>
                    </AdminField>
                    <AdminField
                        id="staff-employment-type"
                        label="Employment type"
                        :error="form.errors.employment_type"
                    >
                        <select
                            id="staff-employment-type"
                            v-model="form.employment_type"
                            class="portal-input"
                        >
                            <option value="">Not recorded</option>
                            <option
                                v-for="type in employmentTypes"
                                :key="type.value"
                                :value="type.value"
                            >
                                {{ type.label }}
                            </option>
                        </select>
                    </AdminField>
                    <AdminField
                        id="staff-line-manager"
                        label="Line manager"
                        hint="Requests go to them first."
                        :error="form.errors.line_manager_id"
                    >
                        <ColleaguePicker
                            id="staff-line-manager"
                            v-model="form.line_manager_id"
                            :colleagues="colleagues"
                            :exclude="member ? [member.id] : []"
                            :invalid="!!form.errors.line_manager_id"
                        />
                    </AdminField>
                    <AdminField
                        id="staff-supervisor"
                        label="Technical supervisor"
                        hint="Guides their technical work."
                        :error="form.errors.supervisor_id"
                    >
                        <ColleaguePicker
                            id="staff-supervisor"
                            v-model="form.supervisor_id"
                            :colleagues="colleagues"
                            :exclude="member ? [member.id] : []"
                            :invalid="!!form.errors.supervisor_id"
                        />
                    </AdminField>
                    <AdminField
                        id="staff-timesheet-reviewer"
                        label="Timesheet reviewer"
                        note="(optional)"
                        hint="Reviews, approves and submits their monthly timesheets. Leave empty for the line manager."
                        :error="form.errors.timesheet_reviewer_id"
                    >
                        <ColleaguePicker
                            id="staff-timesheet-reviewer"
                            v-model="form.timesheet_reviewer_id"
                            :colleagues="colleagues"
                            :exclude="member ? [member.id] : []"
                            :invalid="!!form.errors.timesheet_reviewer_id"
                        />
                    </AdminField>
                    <AdminField
                        id="staff-started-on"
                        label="Employment start date"
                        :error="form.errors.employment_started_on"
                    >
                        <input
                            id="staff-started-on"
                            v-model="form.employment_started_on"
                            type="date"
                            class="portal-input"
                        />
                    </AdminField>
                    <template v-if="!member">
                        <AdminField
                            id="staff-role"
                            label="Access"
                            :error="form.errors.role"
                        >
                            <select
                                id="staff-role"
                                v-model="form.role"
                                class="portal-input"
                            >
                                <option
                                    v-for="role in roleOptions"
                                    :key="role.value"
                                    :value="role.value"
                                >
                                    {{ role.label }}
                                </option>
                            </select>
                        </AdminField>
                        <AdminField
                            v-if="can('salaries.configure')"
                            id="staff-salary"
                            label="Monthly salary (₦)"
                            note="(optional)"
                            :error="form.errors.monthly_salary"
                        >
                            <input
                                id="staff-salary"
                                v-model="form.monthly_salary"
                                type="number"
                                min="0"
                                step="0.01"
                                class="portal-input tabular-nums"
                            />
                        </AdminField>
                    </template>
                </div>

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
                        {{
                            member
                                ? 'Save details'
                                : 'Add and email a password link'
                        }}
                    </SiteButton>
                </div>
            </form>
        </DialogContent>
    </Dialog>
</template>
