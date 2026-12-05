<script setup lang="ts">
import type { MedicineBatch, MedicineProduct } from '@/types/pos';
import { router } from '@inertiajs/vue3';
import { Trash2, X } from 'lucide-vue-next';
import { onMounted, onUnmounted, ref } from 'vue';

const props = defineProps<{
    medicine: MedicineProduct;
    batch: MedicineBatch;
}>();

const emit = defineEmits<{
    close: [];
    success: [];
}>();

const isDeleting = ref(false);

const handleConfirmDelete = () => {
    isDeleting.value = true;
    router.delete(
        route('inventory.batches.destroy', {
            medicine: props.medicine.id,
            batch: props.batch.id,
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                emit('success');
                emit('close');
            },
            onFinish: () => {
                isDeleting.value = false;
            },
        },
    );
};

const handleKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && !isDeleting.value) {
        emit('close');
    }
};

const handleBackdropClick = () => {
    if (!isDeleting.value) {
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
        aria-labelledby="delete-batch-title"
        class="fixed inset-0 z-50 flex items-center justify-center bg-[#333333]/50 p-4 backdrop-blur-[1px]"
        @click.self="handleBackdropClick"
    >
        <div class="relative w-full max-w-[400px] rounded-[10px] border border-[#D9D9D9] bg-white px-6 pb-6 pt-7 text-center shadow-xl">
            <button
                type="button"
                :disabled="isDeleting"
                aria-label="Close delete confirmation"
                class="absolute right-4 top-4 text-[#717173] transition-colors hover:text-[#333333] disabled:opacity-40"
                @click="emit('close')"
            >
                <X class="h-5 w-5" />
            </button>

            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#FFF5F5] text-[#F33E3E]">
                <Trash2 class="h-5 w-5" :stroke-width="2" />
            </div>

            <h2 id="delete-batch-title" class="mt-4 text-[19px] font-semibold text-[#333333]">Delete Batch</h2>

            <p class="mt-2 text-[13px] leading-relaxed text-[#717173]">
                Remove batch <span class="font-semibold text-[#333333]">{{ batch.batchNumber }}</span> ({{ batch.quantity }}
                {{ medicine.unit }}s, exp. {{ batch.expiryDate }}) from
                <span class="font-semibold text-[#333333]">{{ medicine.name }}</span>?
            </p>

            <div class="mt-6 flex items-center justify-center gap-3">
                <button
                    type="button"
                    :disabled="isDeleting"
                    class="inline-flex h-[38px] flex-1 items-center justify-center rounded-[6px] border border-[#D9D9D9] bg-white px-4 text-[13px] font-medium text-[#444444] transition-colors hover:border-[#5AACDB] hover:text-[#5AACDB] disabled:opacity-60"
                    @click="emit('close')"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    :disabled="isDeleting"
                    class="inline-flex h-[38px] flex-1 items-center justify-center rounded-[6px] bg-[#F33E3E] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#D92D20] disabled:opacity-60"
                    @click="handleConfirmDelete"
                >
                    {{ isDeleting ? 'Deleting...' : 'Delete Batch' }}
                </button>
            </div>
        </div>
    </div>
</template>
