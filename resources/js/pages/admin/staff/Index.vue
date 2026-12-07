<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    KeyRound,
    Clock3,
    Pencil,
    ShieldCheck,
    ShieldUser,
    UserMinus,
    UserPlus,
    UserRoundCheck,
} from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import DepartmentsPanel from '@/components/admin/staff/DepartmentsPanel.vue';
import StaffAccessDialog from '@/components/admin/staff/StaffAccessDialog.vue';
import StaffDetailsDialog from '@/components/admin/staff/StaffDetailsDialog.vue';
import WorkingHoursDialog from '@/components/admin/staff/WorkingHoursDialog.vue';
import InputError from '@/components/InputError.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import PortalPageHeader from '@/components/staff/PortalPageHeader.vue';
import { usePermissions } from '@/composables/usePermissions';
import {
    deactivate,
    index,
    passwordLink,
    reactivate,
    salary,
} from '@/routes/admin/staff';
import type {
    AdminStaffMember,
    Colleague,
    Department,
    Option,
    PermissionGroup,
    WeeklySchedule,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Staff accounts', href: index() }],
    },
});

const props = defineProps<{
    staff: AdminStaffMember[];
    formerStaff: AdminStaffMember[];
    departments: Department[];
    colleagues: Colleague[];
    roles: (Option & { description: string })[];
    employmentTypes: Option[];
    permissionCatalogue: PermissionGroup[];
    organisationSchedule: WeeklySchedule;
    today: string;
}>();

const { can } = usePermissions();

/**
 * The staff member whose details, access or hours are open, if any. Looked
 * up from the props so the dialog shows changes saved while it is open.
 */
const selectedId = ref<number | null>(null);
const selected = computed(
    () => props.staff.find((member) => member.id === selectedId.value) ?? null,
);
const isDetailsOpen = ref(false);
const isAccessOpen = ref(false);
const isHoursOpen = ref(false);

const openDetails = (member: AdminStaffMember | null): void => {
    selectedId.value = member?.id ?? null;
    isDetailsOpen.value = true;
};

const openAccess = (member: AdminStaffMember): void => {
    selectedId.value = member.id;
    isAccessOpen.value = true;
};

const openHours = (member: AdminStaffMember): void => {
    selectedId.value = member.id;
    isHoursOpen.value = true;
};

/** The salary being typed for each staff member, in naira, keyed by id. */
const salaries = reactive<Record<number, string>>({});

watch(
    () => props.staff,
    (staff) => {
        for (const member of staff) {
            salaries[member.id] =
                member.monthly_salary === null ||
                member.monthly_salary === undefined
                    ? ''
                    : String(member.monthly_salary);
        }
    },
    { immediate: true },
);

const saveSalary = (member: AdminStaffMember): void => {
    router.put(
        salary.url(member.id),
        { monthly_salary: salaries[member.id] },
        { preserveScroll: true },
    );
};

const naira = (amount: number | null | undefined): string =>
    amount === null || amount === undefined
        ? 'Not set'
        : `₦${amount.toLocaleString('en-NG', { minimumFractionDigits: 2 })}`;

const accessSummary = (member: AdminStaffMember): string => {
    if (member.role !== 'admin') {
        return member.role_label;
    }

    const count = member.permissions.length;

    return `${member.role_label} · ${count} ${count === 1 ? 'permission' : 'permissions'}`;
};

const sendPasswordLink = (member: AdminStaffMember): void => {
    router.post(passwordLink.url(member.id), {}, { preserveScroll: true });
};

const deactivateAccount = (member: AdminStaffMember): void => {
    if (
        !window.confirm(
            `Deactivate ${member.name}'s account? They will be signed out and will no longer be able to sign in. Their attendance records and timesheets are kept.`,
        )
    ) {
        return;
    }

    router.post(deactivate.url(member.id), {}, { preserveScroll: true });
};

const reactivateAccount = (member: AdminStaffMember): void => {
    router.delete(reactivate.url(member.id), { preserveScroll: true });
};
</script>

<template>
    <Head title="Staff accounts" />

    <div>
        <PortalPageHeader eyebrow="Admin" title="Staff accounts">
            <p>
                Everyone who can sign in to the staff portal, their unit,
                reporting lines and level of access. Salaries are shown only to
                administrators allowed to see them.
            </p>
            <template v-if="can('staff.manage')" #actions>
                <SiteButton type="button" @click="openDetails(null)">
                    <UserPlus />
                    Add a staff member
                </SiteButton>
            </template>
        </PortalPageHeader>

        <div class="portal-container space-y-10 py-8 sm:py-10">
            <section class="space-y-3">
                <h2 class="font-heading text-2xl font-bold">
                    {{ staff.length }}
                    {{ staff.length === 1 ? 'account' : 'accounts' }}
                </h2>
                <div class="overflow-x-auto border-y border-border bg-card">
                    <table class="w-full min-w-[68rem] text-left">
                        <thead
                            class="bg-secondary font-display text-[0.85rem] font-bold tracking-[0.1em] uppercase"
                        >
                            <tr>
                                <th class="px-4 py-3">Staff member</th>
                                <th class="px-4 py-3">Unit and reporting</th>
                                <th class="px-4 py-3">Access</th>
                                <th
                                    v-if="can('salaries.view')"
                                    class="px-4 py-3"
                                >
                                    Monthly salary
                                </th>
                                <th class="px-4 py-3">
                                    <span class="sr-only">Actions</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="member in staff"
                                :key="member.id"
                                class="align-top"
                            >
                                <td class="px-4 py-3">
                                    <span class="font-heading font-bold">{{
                                        member.name
                                    }}</span>
                                    <span
                                        v-if="member.is_current_user"
                                        class="ml-2 text-[0.9rem] text-muted-foreground"
                                        >(you)</span
                                    >
                                    <span
                                        class="block text-[0.9rem] text-muted-foreground"
                                    >
                                        <template v-if="member.staff_number"
                                            >{{ member.staff_number }} ·
                                        </template>
                                        {{ member.job_title ?? 'No job title' }}
                                    </span>
                                    <span
                                        class="block text-[0.9rem] text-muted-foreground"
                                        >{{ member.email }}</span
                                    >
                                    <span
                                        v-if="member.has_two_factor"
                                        class="mt-1 flex items-center gap-1.5 text-[0.9rem]"
                                    >
                                        <ShieldCheck
                                            class="size-4 text-brand-600"
                                        />
                                        Two-factor on
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-[0.95rem]">
                                    <span class="block font-semibold">{{
                                        member.department ?? 'No unit'
                                    }}</span>
                                    <span
                                        v-if="member.line_manager"
                                        class="block text-muted-foreground"
                                        >Line manager:
                                        {{ member.line_manager }}</span
                                    >
                                    <span
                                        v-if="member.supervisor"
                                        class="block text-muted-foreground"
                                        >Supervisor:
                                        {{ member.supervisor }}</span
                                    >
                                    <span
                                        v-if="member.employment_type_label"
                                        class="block text-muted-foreground"
                                        >{{ member.employment_type_label
                                        }}<template
                                            v-if="member.employment_started_on"
                                        >
                                            since
                                            {{
                                                member.employment_started_on
                                            }}</template
                                        ></span
                                    >
                                </td>
                                <td class="px-4 py-3 text-[0.95rem]">
                                    {{ accessSummary(member) }}
                                </td>
                                <td
                                    v-if="can('salaries.view')"
                                    class="px-4 py-3"
                                >
                                    <form
                                        v-if="can('salaries.configure')"
                                        class="flex items-center gap-2"
                                        @submit.prevent="saveSalary(member)"
                                    >
                                        <label
                                            :for="`salary-${member.id}`"
                                            class="sr-only"
                                            >Monthly salary for
                                            {{ member.name }} in naira</label
                                        >
                                        <input
                                            :id="`salary-${member.id}`"
                                            v-model="salaries[member.id]"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            placeholder="Not set"
                                            class="portal-input w-36 py-2 tabular-nums"
                                        />
                                        <button
                                            type="submit"
                                            class="font-semibold text-brand-700 hover:underline dark:text-brand-200"
                                        >
                                            Save
                                        </button>
                                    </form>
                                    <span v-else class="tabular-nums">{{
                                        naira(member.monthly_salary)
                                    }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-col items-end gap-2">
                                        <SiteButton
                                            v-if="can('staff.manage')"
                                            type="button"
                                            variant="link"
                                            @click="openDetails(member)"
                                        >
                                            <Pencil />
                                            Details
                                        </SiteButton>
                                        <SiteButton
                                            v-if="
                                                can('permissions.manage') &&
                                                !member.is_current_user
                                            "
                                            type="button"
                                            variant="link"
                                            @click="openAccess(member)"
                                        >
                                            <ShieldUser />
                                            Access
                                        </SiteButton>
                                        <SiteButton
                                            v-if="can('working-hours.manage')"
                                            type="button"
                                            variant="link"
                                            @click="openHours(member)"
                                        >
                                            <Clock3 />
                                            Working hours
                                        </SiteButton>
                                        <template
                                            v-if="
                                                can('staff.manage') &&
                                                !member.is_current_user
                                            "
                                        >
                                            <SiteButton
                                                type="button"
                                                variant="link"
                                                @click="
                                                    sendPasswordLink(member)
                                                "
                                            >
                                                <KeyRound />
                                                Email a password link
                                            </SiteButton>
                                            <button
                                                type="button"
                                                class="inline-flex items-center gap-1.5 font-semibold text-destructive hover:underline"
                                                @click="
                                                    deactivateAccount(member)
                                                "
                                            >
                                                <UserMinus class="size-4" />
                                                Deactivate (left CHICD)
                                            </button>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <InputError :message="$page.props.errors.account" />
            </section>

            <DepartmentsPanel
                v-if="can('staff.manage') && can('staff.all-units')"
                :departments="departments"
                :colleagues="colleagues"
            />

            <section v-if="formerStaff.length" class="space-y-3">
                <div>
                    <h2 class="font-heading text-2xl font-bold">
                        Former staff
                    </h2>
                    <p class="text-muted-foreground">
                        Deactivated accounts cannot sign in. Their attendance
                        records and timesheets are kept and still appear for the
                        months they worked.
                    </p>
                </div>
                <ul
                    class="divide-y divide-border border-y border-border bg-card"
                >
                    <li
                        v-for="member in formerStaff"
                        :key="member.id"
                        class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3"
                    >
                        <div class="min-w-0">
                            <span class="font-heading font-bold">{{
                                member.name
                            }}</span>
                            <span
                                class="block text-[0.9rem] text-muted-foreground"
                                >{{ member.email }} · deactivated
                                {{ member.deactivated_on
                                }}<template v-if="member.deactivated_by">
                                    by {{ member.deactivated_by }}</template
                                ></span
                            >
                        </div>
                        <SiteButton
                            v-if="can('staff.manage')"
                            type="button"
                            variant="link"
                            class="ml-auto"
                            @click="reactivateAccount(member)"
                        >
                            <UserRoundCheck />
                            Reactivate
                        </SiteButton>
                    </li>
                </ul>
            </section>
        </div>

        <StaffDetailsDialog
            v-model:open="isDetailsOpen"
            :member="selected"
            :departments="departments"
            :colleagues="colleagues"
            :employment-types="employmentTypes"
            :roles="roles"
        />
        <WorkingHoursDialog
            v-model:open="isHoursOpen"
            :member="selected"
            :organisation-schedule="organisationSchedule"
            :today="today"
        />
        <StaffAccessDialog
            v-model:open="isAccessOpen"
            :member="selected"
            :roles="roles"
            :catalogue="permissionCatalogue"
        />
    </div>
</template>
