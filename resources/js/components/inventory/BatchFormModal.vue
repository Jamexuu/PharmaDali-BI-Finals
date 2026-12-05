<script setup lang="ts">
import FormFieldError from '@/components/auth/FormFieldError.vue';
import type { MedicineBatch, MedicineProduct } from '@/types/pos';
import { useForm } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted } from 'vue';

const props = defineProps<{
    medicine: MedicineProduct;
    batch: MedicineBatch | null;
}>();

const emit = defineEmits<{
    close: [];
    success: [];
}>();

const isEditing = computed(() => Boolean(props.batch));

const nextBatchSuggestion = () => {
    const count = (props.medicine.batches?.length ?? 0) + 1;
    const prefix = props.medicine.sku.replace(/^PD-/, '');
    return `${prefix}-B${String(count).padStart(2, '0')}`;
};

const form = useForm({
    batch_number: props.batch?.batchNumber ?? nextBatchSuggestion(),
    quantity: props.batch ? String(props.batch.quantity) : '20',
    expiry_date: props.batch?.expiryDate ?? '',
    received_at: props.batch?.receivedAt ?? new Date().toISOString().slice(0, 10),
});

const handleSubmit = () => {
    const transformed = form.transform((data) => ({
        batch_number: data.batch_number.trim().toUpperCase(),
        quantity: Number.parseInt(data.quantity || '0', 10),
        expiry_date: data.expiry_date,
        received_at: data.received_at || null,
    }));

    if (props.batch) {
        transformed.patch(
            route('inventory.batches.update', {
                medicine: props.medicine.id,
                batch: props.batch.id,
            }),
            {
                preserveScroll: true,
                onSuccess: () => {
                    emit('success');
                    emit('close');
                },
            },
        );
    } else {
        transformed.post(route('inventory.batches.store', { medicine: props.medicine.id }), {
            preserveScroll: true,
            onSuccess: () => {
                emit('success');
                emit('close');
            },
        });
    }
};

const handleKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && !form.processing) {
        emit('close');
    }
};

const handleBackdropClick = () => {
    if (!form.processing) {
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
        aria-labelledby="batch-modal-title"
        class="fixed inset-0 z-50 flex items-center justify-center bg-[#333333]/50 p-4 backdrop-blur-[1px]"
        @click.self="handleBackdropClick"
    >
        <div class="w-full max-w-[440px] rounded-[10px] border border-[#D9D9D9] bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between gap-3 border-b border-[#EEEEEE] pb-4">
                <div>
                    <h2 id="batch-modal-title" class="text-[18px] font-semibold text-[#5AACDB]">
                        {{ isEditing ? 'Edit Batch' : 'Add Batch Stock' }}
                    </h2>
                    <p class="mt-0.5 text-[12px] text-[#717173]">
                        {{ medicine.name }} ({{ medicine.dosage }}) &middot; {{ medicine.sku }}
                    </p>
                </div>
                <button
                    type="button"
                    :disabled="form.processing"
                    aria-label="Close modal"
                    class="text-[#717173] transition-colors hover:text-[#333333] disabled:opacity-40"
                    @click="emit('close')"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <form class="mt-5 space-y-4" @submit.prevent="handleSubmit">
                <div>
                    <label for="batch-number" class="mb-1.5 block text-[12px] font-medium text-[#444444]">Batch / Lot Number</label>
                    <input
                        id="batch-number"
                        v-model="form.batch_number"
                        type="text"
                        placeholder="e.g. BIO-2026-C"
                        class="h-[42px] w-full rounded-[8px] border-0 bg-[#EEEEEE] px-4 text-[13px] text-[#444444] placeholder:text-[#B5B5B5] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                    />
                    <FormFieldError id="batch-number-error" :message="form.errors.batch_number" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="batch-qty" class="mb-1.5 block text-[12px] font-medium text-[#444444]">
                            Quantity ({{ medicine.unit }}s)
                        </label>
                        <input
                            id="batch-qty"
                            v-model="form.quantity"
                            type="number"
                            :min="isEditing ? 0 : 1"
                            step="1"
                            class="h-[42px] w-full rounded-[8px] border-0 bg-[#EEEEEE] px-4 text-[13px] text-[#444444] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                        />
                        <FormFieldError id="batch-qty-error" :message="form.errors.quantity" />
                    </div>

                    <div>
                        <label for="batch-expiry" class="mb-1.5 block text-[12px] font-medium text-[#444444]">Expiry Date</label>
                        <input
                            id="batch-expiry"
                            v-model="form.expiry_date"
                            type="date"
                            class="h-[42px] w-full rounded-[8px] border-0 bg-[#EEEEEE] px-4 text-[13px] text-[#444444] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                        />
                        <FormFieldError id="batch-expiry-error" :message="form.errors.expiry_date" />
                    </div>
                </div>

                <div>
                    <label for="batch-received" class="mb-1.5 block text-[12px] font-medium text-[#444444]">Date Received</label>
                    <input
                        id="batch-received"
                        v-model="form.received_at"
                        type="date"
                        class="h-[42px] w-full rounded-[8px] border-0 bg-[#EEEEEE] px-4 text-[13px] text-[#444444] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                    />
                    <FormFieldError id="batch-received-error" :message="form.errors.received_at" />
                </div>

                <div class="flex items-center justify-end gap-2.5 border-t border-[#EEEEEE] pt-4">
                    <button
                        type="button"
                        :disabled="form.processing"
                        class="inline-flex h-[38px] items-center justify-center rounded-[6px] border border-[#D9D9D9] bg-white px-4 text-[13px] font-medium text-[#444444] transition-colors hover:border-[#5AACDB] hover:text-[#5AACDB] disabled:opacity-60"
                        @click="emit('close')"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex h-[38px] items-center justify-center rounded-[6px] bg-[#5AACDB] px-5 text-[13px] font-medium text-white transition-colors hover:bg-[#4B9DCA] active:bg-[#428EB9] disabled:opacity-60"
                    >
                        {{ form.processing ? 'Saving...' : isEditing ? 'Save Batch' : 'Add Batch' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
