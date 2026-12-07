<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import LanguagePicker from '@/components/site/LanguagePicker.vue';
import SocialLinks from '@/components/site/SocialLinks.vue';
import { login } from '@/routes';
import policies from '@/routes/policies';
</script>

<template>
    <div class="hidden border-b border-stone-200 bg-white text-[0.85rem] text-stone-600 md:block">
        <div class="site-container flex h-10 items-center justify-end gap-6">
            <div class="flex items-center gap-5">
                <LanguagePicker />
                <Link :href="policies.feedback()" class="hover:text-brand-700"
                    >Report a concern</Link
                >
                <Link :href="login()" class="hover:text-brand-700"
                    >Staff portal</Link
                >
                <SocialLinks
                    class="[&_a]:size-7 [&_a]:bg-transparent [&_a]:text-brand-900 [&_a:hover]:bg-brand-50 [&_svg]:size-4"
                />
            </div>
        </div>
    </div>
</template>
