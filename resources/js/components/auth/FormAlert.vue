<script setup lang="ts">
import { AlertCircle } from 'lucide-vue-next';

export type FormAlertVariant = 'error' | 'success';

withDefaults(
    defineProps<{
        message: string;
        variant?: FormAlertVariant;
    }>(),
    {
        variant: 'error',
    },
);

const variantClasses: Record<FormAlertVariant, string> = {
    error: 'flex items-center gap-2 border-[#F33E3E]/30 bg-[#FFF5F5] text-[#D92D20]',
    success: 'border-emerald-200 bg-emerald-50 text-center text-emerald-700',
};
</script>

<template>
    <div
        :role="variant === 'error' ? 'alert' : 'status'"
        :class="['mb-5 rounded-[8px] border px-3.5 py-2.5 text-[12px] font-medium', variantClasses[variant]]"
    >
        <AlertCircle v-if="variant === 'error'" class="h-4 w-4 shrink-0 text-[#F33E3E]" />
        <span>{{ message }}</span>
    </div>
</template>
