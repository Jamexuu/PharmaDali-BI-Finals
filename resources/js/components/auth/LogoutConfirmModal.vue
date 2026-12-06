<script setup lang="ts">
import { LogOut, X } from 'lucide-vue-next';
import { onMounted, onUnmounted } from 'vue';

const props = defineProps<{
    userName: string;
    adminId: string;
    processing: boolean;
}>();

const emit = defineEmits<{
    confirm: [];
    cancel: [];
}>();

const handleKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && !props.processing) {
        emit('cancel');
    }
};

const handleBackdropClick = () => {
    if (!props.processing) {
        emit('cancel');
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Teleport to="body">
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="logout-confirm-title"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#333333]/50 p-4 font-poppins backdrop-blur-[1px]"
            @click.self="handleBackdropClick"
        >
            <div class="relative w-full max-w-[400px] rounded-[10px] border border-[#D9D9D9] bg-white px-6 pb-6 pt-7 text-center shadow-xl">
                <button
                    type="button"
                    :disabled="processing"
                    aria-label="Close confirmation modal"
                    class="absolute right-4 top-4 text-[#717173] transition-colors hover:text-[#333333] disabled:cursor-not-allowed disabled:opacity-40"
                    @click="emit('cancel')"
                >
                    <X class="h-5 w-5" />
                </button>

                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#FFF5F5] text-[#F33E3E]">
                    <LogOut class="h-6 w-6" :stroke-width="2" />
                </div>

                <h2 id="logout-confirm-title" class="mt-4 text-[20px] font-semibold text-[#333333]">Confirm Log Out</h2>

                <p class="mt-2 text-[13px] leading-relaxed text-[#717173]">
                    Are you sure you want to log out as
                    <span class="font-semibold text-[#333333]">{{ userName }}</span>
                    (<span class="font-semibold text-[#5AACDB]">{{ adminId }}</span>)?
                </p>

                <div class="mt-6 flex items-center justify-center gap-3">
                    <button
                        type="button"
                        :disabled="processing"
                        class="inline-flex h-[38px] flex-1 items-center justify-center rounded-[6px] border border-[#D9D9D9] bg-white px-4 text-[13px] font-medium text-[#444444] transition-colors hover:border-[#5AACDB] hover:text-[#5AACDB] disabled:cursor-not-allowed disabled:opacity-60"
                        @click="emit('cancel')"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        :disabled="processing"
                        class="inline-flex h-[38px] flex-1 items-center justify-center rounded-[6px] bg-[#F33E3E] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#D92D20] active:bg-[#C02419] disabled:cursor-not-allowed disabled:opacity-60"
                        @click="emit('confirm')"
                    >
                        {{ processing ? 'Logging out...' : 'Log Out' }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
