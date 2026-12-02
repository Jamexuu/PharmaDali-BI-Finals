<script setup lang="ts">
import AuthBrandHeader from '@/components/auth/AuthBrandHeader.vue';
import LoginFormCard from '@/components/auth/LoginFormCard.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="Log In" />

    <main class="flex min-h-screen flex-col items-center justify-center bg-[#F1F4FF] px-4 pb-40 pt-6 font-poppins text-[#333333]">
        <div class="flex w-full max-w-[460px] flex-col items-center">
            <AuthBrandHeader />
            <LoginFormCard :status="status" />
        </div>
    </main>
</template>
