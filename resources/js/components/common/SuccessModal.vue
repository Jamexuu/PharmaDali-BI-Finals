<script setup lang="ts">
import { CheckCircle2, X } from 'lucide-vue-next';
import { onMounted, onUnmounted } from 'vue';

withDefaults(
    defineProps<{
        title: string;
        message: string;
        primaryLabel?: string;
        secondaryLabel?: string;
    }>(),
    {
        primaryLabel: 'OK',
        secondaryLabel: '',
    },
);

const emit = defineEmits<{
    close: [];
    secondary: [];
}>();

const handleKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape') {
        emit('close');
    }
};

onMounted(() => window.addEventListener('keydown', handleKeydown));
onUnmounted(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <div
        role="dialog"
        aria-modal="true"
        aria-labelledby="success-modal-title"
        class="fixed inset-0 z-50 flex items-center justify-center bg-[#333333]/50 p-4 backdrop-blur-[1px]"
        @click.self="emit('close')"
    >
        <div class="relative w-full max-w-[400px] rounded-[10px] border border-[#D9D9D9] bg-white px-6 pb-6 pt-7 text-center shadow-xl">
            <button
                type="button"
                aria-label="Close success modal"
                class="absolute right-4 top-4 text-[#717173] transition-colors hover:text-[#333333]"
                @click="emit('close')"
            >
                <X class="h-5 w-5" />
            </button>

            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                <CheckCircle2 class="h-6 w-6" :stroke-width="2" />
            </div>

            <h2 id="success-modal-title" class="mt-4 text-[20px] font-semibold text-[#333333]">{{ title }}</h2>

            <p class="mt-2 text-[13px] leading-relaxed text-[#717173]">{{ message }}</p>

            <div class="mt-6 flex items-center justify-center gap-3">
                <button
                    v-if="secondaryLabel"
                    type="button"
                    class="inline-flex h-[38px] flex-1 items-center justify-center rounded-[6px] border border-[#D9D9D9] bg-white px-4 text-[13px] font-medium text-[#444444] transition-colors hover:border-[#5AACDB] hover:text-[#5AACDB]"
                    @click="emit('secondary')"
                >
                    {{ secondaryLabel }}
                </button>
                <button
                    type="button"
                    :class="[
                        'inline-flex h-[38px] items-center justify-center rounded-[6px] bg-[#5AACDB] px-6 text-[13px] font-medium text-white transition-colors hover:bg-[#4B9DCA] active:bg-[#428EB9]',
                        secondaryLabel ? 'flex-1' : 'min-w-[140px]',
                    ]"
                    @click="emit('close')"
                >
                    {{ primaryLabel }}
                </button>
            </div>
        </div>
    </div>
</template>
