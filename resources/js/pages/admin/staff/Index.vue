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
    Wallet,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import DeleteStaffDialog from '@/components/admin/staff/DeleteStaffDialog.vue';
import DepartmentsPanel from '@/components/admin/staff/DepartmentsPanel.vue';
import SalarySetupDialog from '@/components/admin/staff/SalarySetupDialog.vue';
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
} from '@/routes/admin/staff';
import type {
    AdminStaffMember,
    Colleague,
    DeductionType,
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
    assignableRoles: string[];
    employmentTypes: Option[];
    staffCategories: Option[];
    /** Active staff in each category, among the staff listed. */
    categoryCounts: { value: string | null; label: string; count: number }[];
    permissionCatalogue: PermissionGroup[];
    organisationSchedule: WeeklySchedule;
    today: string;
    /** Empty for administrators who may not see salaries. */
    deductionTypes: DeductionType[];
    deductionMethods: Option[];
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
const isSalaryOpen = ref(false);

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

const openSalary = (member: AdminStaffMember): void => {
    selectedId.value = member.id;
    isSalaryOpen.value = true;
};

/** Statutory deductions not yet set up for the staff member, by name. */
const deductionsMissing = (member: AdminStaffMember): string[] =>
    props.deductionTypes
        .filter(
            (type) =>
                type.is_statutory &&
                !member.deductions?.some(
                    (deduction) => deduction.deduction_type_id === type.id,
                ),
        )
        .map((type) => type.name);

const deductionsApplying = (member: AdminStaffMember): number =>
    member.deductions?.filter(
        (deduction) => deduction.method !== 'not_applicable',
    ).length ?? 0;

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

const memberToDelete = ref<AdminStaffMember | null>(null);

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
            <section aria-labelledby="category-counts" class="space-y-3">
                <h2 id="category-counts" class="site-label dark:text-brand-300">
                    Staff by category
                </h2>
                <ul
                    class="grid grid-cols-2 gap-px border border-border bg-border sm:grid-cols-3 lg:grid-cols-6"
                >
                    <li
                        v-for="category in categoryCounts"
                        :key="category.value ?? 'none'"
                        class="bg-card px-4 py-3"
                    >
                        <span
                            class="block font-display text-3xl font-extrabold tabular-nums"
                            >{{ category.count }}</span
                        >
                        <span class="text-[0.95rem] text-muted-foreground">{{
                            category.label
                        }}</span>
                    </li>
                </ul>
            </section>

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
                                        class="block"
                                        :class="
                                            member.staff_category_label
                                                ? ''
                                                : 'text-destructive'
                                        "
                                        >{{
                                            member.staff_category_label ??
                                            'No staff category yet'
                                        }}</span
                                    >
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
                                    <span
                                        class="block font-semibold tabular-nums"
                                        >{{
                                            naira(member.monthly_salary)
                                        }}</span
                                    >
                                    <span
                                        v-if="deductionsMissing(member).length"
                                        class="block text-[0.9rem] text-destructive"
                                        >Not set up:
                                        {{
                                            deductionsMissing(member).join(', ')
                                        }}</span
                                    >
                                    <span
                                        v-else
                                        class="block text-[0.9rem] text-muted-foreground"
                                        >{{ deductionsApplying(member) }}
                                        {{
                                            deductionsApplying(member) === 1
                                                ? 'deduction'
                                                : 'deductions'
                                        }}</span
                                    >
                                    <SiteButton
                                        v-if="can('salaries.configure')"
                                        type="button"
                                        variant="link"
                                        class="mt-1"
                                        @click="openSalary(member)"
                                    >
                                        <Wallet />
                                        Salary setup
                                    </SiteButton>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-col items-end gap-2">
                                        <SiteButton
                                            v-if="
                                                can('staff.manage') &&
                                                !member.is_protected
                                            "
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
                                                !member.is_current_user &&
                                                !member.is_protected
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
                                                !member.is_current_user &&
                                                !member.is_protected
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
                                        <span
                                            v-if="
                                                member.is_protected &&
                                                can('staff.manage')
                                            "
                                            class="max-w-[14rem] text-right text-[0.85rem] text-muted-foreground"
                                        >
                                            {{
                                                member.role === 'owner'
                                                    ? 'Owner account: only an Owner can change it.'
                                                    : 'Only a Chief Admin or the Owner can change this account.'
                                            }}
                                        </span>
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
                            v-if="can('staff.manage') && !member.is_protected"
                            type="button"
                            variant="link"
                            class="ml-auto"
                            @click="reactivateAccount(member)"
                        >
                            <UserRoundCheck />
                            Reactivate
                        </SiteButton>
                        <button
                            v-if="can('staff.manage') && !member.is_protected"
                            type="button"
                            class="font-semibold text-destructive hover:underline"
                            @click="memberToDelete = member"
                        >
                            Delete permanently
                        </button>
                    </li>
                </ul>
            </section>
        </div>

        <DeleteStaffDialog v-model="memberToDelete" />
        <StaffDetailsDialog
            v-model:open="isDetailsOpen"
            :member="selected"
            :departments="departments"
            :colleagues="colleagues"
            :employment-types="employmentTypes"
            :staff-categories="staffCategories"
            :roles="roles"
            :assignable-roles="assignableRoles"
        />
        <WorkingHoursDialog
            v-model:open="isHoursOpen"
            :member="selected"
            :organisation-schedule="organisationSchedule"
            :today="today"
        />
        <SalarySetupDialog
            v-model:open="isSalaryOpen"
            :member="selected"
            :deduction-types="deductionTypes"
            :deduction-methods="deductionMethods"
        />
        <StaffAccessDialog
            v-model:open="isAccessOpen"
            :member="selected"
            :roles="roles"
            :assignable-roles="assignableRoles"
            :catalogue="permissionCatalogue"
        />
    </div>
</template>
