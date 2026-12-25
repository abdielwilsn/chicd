<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import AdminField from '@/components/admin/AdminField.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import SiteButton from '@/components/site/SiteButton.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { destroy } from '@/routes/admin/staff';
import type { AdminStaffMember } from '@/types';

const member = defineModel<AdminStaffMember | null>({ required: true });

const form = useForm({ password: '' });

const close = (): void => {
    member.value = null;
    form.reset();
    form.clearErrors();
};

const submit = (): void => {
    if (!member.value) {
        return;
    }

    form.delete(destroy.url(member.value.id), {
        preserveScroll: true,
        onSuccess: close,
    });
};
</script>

<!-- Confirms, with the administrator's password, deleting a former account. -->
<template>
    <Dialog :open="member !== null" @update:open="(open) => open || close()">
        <DialogContent v-if="member">
            <DialogTitle>Delete {{ member.name }}'s account?</DialogTitle>
            <DialogDescription>
                This also deletes their attendance, timesheets, requests and
                payroll records, and cannot be undone. Download any payslips and
                timesheets you need to keep first.
            </DialogDescription>
            <form class="grid gap-5" @submit.prevent="submit">
                <AdminField
                    id="delete-password"
                    label="Your password"
                    :error="form.errors.password"
                >
                    <PasswordInput
                        id="delete-password"
                        v-model="form.password"
                        required
                        autocomplete="current-password"
                    />
                </AdminField>
                <div class="flex flex-wrap gap-3">
                    <SiteButton type="submit" :disabled="form.processing">
                        Delete permanently
                    </SiteButton>
                    <SiteButton variant="outline" @click="close">
                        Cancel
                    </SiteButton>
                </div>
            </form>
        </DialogContent>
    </Dialog>
</template>
