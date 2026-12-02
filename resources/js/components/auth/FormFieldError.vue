<script setup lang="ts">
import { AlertCircle } from 'lucide-vue-next';

defineProps<{
    id: string;
    message?: string;
}>();
</script>

<template>
    <p v-if="message" :id="id" role="alert" class="mt-1.5 flex items-center gap-1.5 text-[12px] text-[#F33E3E]">
        <AlertCircle class="h-3.5 w-3.5 shrink-0" />
        <span>{{ message }}</span>
    </p>
</template>
