<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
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
import { usePermissions } from '@/composables/usePermissions';
import { access } from '@/routes/admin/staff';
import type { AdminStaffMember, Option, PermissionGroup } from '@/types';

const props = defineProps<{
    member: AdminStaffMember | null;
    roles: (Option & { description: string })[];
    /** The levels the signed-in administrator may give. */
    assignableRoles: string[];
    catalogue: PermissionGroup[];
}>();

const open = defineModel<boolean>('open', { required: true });

const { can, hasFullAccess } = usePermissions();

const form = useForm({
    role: 'staff' as string,
    permissions: [] as string[],
});

watch(open, (isOpen) => {
    if (!isOpen || !props.member) {
        return;
    }

    form.clearErrors();
    form.defaults({
        role: props.member.role,
        permissions:
            props.member.role === 'admin' ? [...props.member.permissions] : [],
    });
    form.reset();
});

/** Every permission's prerequisites, keyed by permission. */
const implied = computed(() => {
    const map = new Map<string, string[]>();

    for (const group of props.catalogue) {
        for (const permission of group.permissions) {
            map.set(permission.value, permission.implies);
        }
    }

    return map;
});

/** Permissions another ticked permission needs, which cannot be unticked. */
const required = computed(() => {
    const needed = new Set<string>();

    for (const permission of form.permissions) {
        for (const prerequisite of implied.value.get(permission) ?? []) {
            needed.add(prerequisite);
        }
    }

    return needed;
});

const toggle = (permission: string, checked: boolean): void => {
    const next = new Set(form.permissions);

    if (checked) {
        next.add(permission);

        for (const prerequisite of implied.value.get(permission) ?? []) {
            next.add(prerequisite);
        }
    } else {
        next.delete(permission);
    }

    form.permissions = [...next];
};

/** An administrator without full access can only give what they have. */
const canGive = (permission: string): boolean =>
    hasFullAccess.value || can(permission);

const roleOptions = computed(() =>
    props.roles.filter((role) => props.assignableRoles.includes(role.value)),
);

const save = (): void => {
    if (!props.member) {
        return;
    }

    form.put(access.url(props.member.id), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-3xl">
            <form v-if="member" class="space-y-6" @submit.prevent="save">
                <DialogHeader>
                    <DialogTitle class="font-heading text-xl">
                        {{ member.name }}'s access
                    </DialogTitle>
                    <DialogDescription>
                        Give administrators only what their responsibilities
                        need. Unless "All units" is ticked, staff records are
                        limited to the units they belong to or head and the
                        staff who report to them.
                    </DialogDescription>
                </DialogHeader>

                <fieldset class="space-y-2">
                    <legend class="portal-label-text">Level of access</legend>
                    <label
                        v-for="role in roleOptions"
                        :key="role.value"
                        class="flex items-start gap-3 border border-border px-4 py-3"
                        :class="
                            form.role === role.value
                                ? 'border-brand-600 bg-brand-50 dark:bg-brand-900/40'
                                : ''
                        "
                    >
                        <input
                            v-model="form.role"
                            type="radio"
                            name="role"
                            :value="role.value"
                            class="mt-1"
                        />
                        <span>
                            <span class="font-semibold">{{ role.label }}</span>
                            <span
                                class="block text-[0.95rem] text-muted-foreground"
                                >{{ role.description }}</span
                            >
                        </span>
                    </label>
                    <InputError :message="form.errors.role" />
                </fieldset>

                <div v-if="form.role === 'admin'" class="space-y-5">
                    <fieldset
                        v-for="group in catalogue"
                        :key="group.group"
                        class="space-y-2"
                    >
                        <legend
                            class="font-display text-[0.85rem] font-bold tracking-[0.1em] uppercase"
                        >
                            {{ group.group }}
                        </legend>
                        <div class="grid gap-x-6 gap-y-2 sm:grid-cols-2">
                            <label
                                v-for="permission in group.permissions"
                                :key="permission.value"
                                class="flex items-start gap-3"
                                :class="
                                    canGive(permission.value)
                                        ? ''
                                        : 'opacity-50'
                                "
                            >
                                <input
                                    type="checkbox"
                                    class="mt-1"
                                    :checked="
                                        form.permissions.includes(
                                            permission.value,
                                        )
                                    "
                                    :disabled="
                                        !canGive(permission.value) ||
                                        required.has(permission.value)
                                    "
                                    @change="
                                        toggle(
                                            permission.value,
                                            ($event.target as HTMLInputElement)
                                                .checked,
                                        )
                                    "
                                />
                                <span>
                                    {{ permission.label }}
                                    <span
                                        v-if="required.has(permission.value)"
                                        class="block text-[0.85rem] text-muted-foreground"
                                        >Needed by another ticked
                                        permission</span
                                    >
                                </span>
                            </label>
                        </div>
                    </fieldset>
                    <InputError :message="form.errors.permissions" />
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
                        Save access
                    </SiteButton>
                </div>
            </form>
        </DialogContent>
    </Dialog>
</template>
