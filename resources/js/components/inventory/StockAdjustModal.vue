<script setup lang="ts">
import FormFieldError from '@/components/auth/FormFieldError.vue';
import CustomDropdown, { type DropdownOption } from '@/components/common/CustomDropdown.vue';
import type { MedicineProduct } from '@/types/pos';
import { useForm } from '@inertiajs/vue3';
import { ArrowDownCircle, ArrowUpCircle, X } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps<{
    medicine: MedicineProduct;
}>();

const emit = defineEmits<{
    close: [];
    success: [];
}>();

const batches = computed(() => props.medicine.batches ?? []);
const stockInMode = ref<'new' | 'existing'>(batches.value.length > 0 ? 'new' : 'new');

const existingBatchOptions = computed<DropdownOption<string>[]>(() =>
    batches.value.map((batch) => ({
        value: String(batch.id),
        label: batch.batchNumber,
        description: `Exp: ${batch.expiryDate} · ${batch.quantity} ${props.medicine.unit}s`,
    })),
);

const stockOutBatchOptions = computed<DropdownOption<string>[]>(() => [
    {
        value: 'fefo',
        label: 'Auto FEFO',
        description: 'Deduct from soonest-expiring batch first',
    },
    ...batches.value.map((batch) => ({
        value: String(batch.id),
        label: batch.batchNumber,
        description: `Exp: ${batch.expiryDate} · ${batch.quantity} ${props.medicine.unit}s`,
        disabled: batch.quantity === 0,
    })),
]);

const nextBatchSuggestion = () => {
    const count = batches.value.length + 1;
    const prefix = props.medicine.sku.replace(/^PD-/, '');
    return `${prefix}-B${String(count).padStart(2, '0')}`;
};

const form = useForm({
    type: 'in' as 'in' | 'out',
    quantity: '10',
    batch_id: batches.value[0]?.id ? String(batches.value[0].id) : '',
    out_batch_id: 'fefo',
    batch_number: nextBatchSuggestion(),
    expiry_date: '',
});

const parsedQty = computed(() => {
    const val = Number.parseInt(form.quantity || '0', 10);
    return Number.isFinite(val) && val > 0 ? val : 0;
});

const selectedOutBatch = computed(() => {
    if (form.out_batch_id === 'fefo') {
        return null;
    }

    return batches.value.find((batch) => String(batch.id) === form.out_batch_id) ?? null;
});

const projectedTotalStock = computed(() => {
    if (form.type === 'in') {
        return props.medicine.stock + parsedQty.value;
    }

    return Math.max(0, props.medicine.stock - parsedQty.value);
});

const handleSubmit = () => {
    form.transform((data) => {
        const qty = Number.parseInt(data.quantity || '0', 10);

        if (data.type === 'in') {
            if (stockInMode.value === 'existing' && data.batch_id) {
                return {
                    type: 'in',
                    quantity: qty,
                    batch_id: Number.parseInt(data.batch_id, 10),
                };
            }

            return {
                type: 'in',
                quantity: qty,
                batch_number: data.batch_number.trim().toUpperCase(),
                expiry_date: data.expiry_date,
            };
        }

        if (data.out_batch_id !== 'fefo') {
            return {
                type: 'out',
                quantity: qty,
                batch_id: Number.parseInt(data.out_batch_id, 10),
            };
        }

        return {
            type: 'out',
            quantity: qty,
        };
    }).patch(route('inventory.stock', { medicine: props.medicine.id }), {
        preserveScroll: true,
        onSuccess: () => {
            emit('success');
            emit('close');
        },
    });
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
        aria-labelledby="stock-adjust-title"
        class="fixed inset-0 z-50 flex items-center justify-center bg-[#333333]/50 p-4 backdrop-blur-[1px]"
        @click.self="handleBackdropClick"
    >
        <div class="w-full max-w-[460px] rounded-[10px] border border-[#D9D9D9] bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between gap-3 border-b border-[#EEEEEE] pb-4">
                <div>
                    <h2 id="stock-adjust-title" class="text-[18px] font-semibold text-[#5AACDB]">Adjust Batch Stock</h2>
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
                <div class="grid grid-cols-2 gap-2.5">
                    <button
                        type="button"
                        :class="[
                            'inline-flex h-[40px] items-center justify-center gap-1.5 rounded-[6px] border text-[13px] font-medium transition-colors',
                            form.type === 'in'
                                ? 'border-[#5AACDB] bg-[#5AACDB] text-white'
                                : 'border-[#D9D9D9] bg-white text-[#444444] hover:border-[#5AACDB]',
                        ]"
                        @click="form.type = 'in'"
                    >
                        <ArrowUpCircle class="h-4 w-4" />
                        <span>Stock In</span>
                    </button>

                    <button
                        type="button"
                        :class="[
                            'inline-flex h-[40px] items-center justify-center gap-1.5 rounded-[6px] border text-[13px] font-medium transition-colors',
                            form.type === 'out'
                                ? 'border-[#F33E3E] bg-[#F33E3E] text-white'
                                : 'border-[#D9D9D9] bg-white text-[#444444] hover:border-[#F33E3E]',
                        ]"
                        @click="form.type = 'out'"
                    >
                        <ArrowDownCircle class="h-4 w-4" />
                        <span>Stock Out</span>
                    </button>
                </div>

                <template v-if="form.type === 'in'">
                    <div v-if="batches.length > 0" class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            :class="[
                                'h-[34px] rounded-[6px] border text-[12px] font-medium transition-colors',
                                stockInMode === 'new'
                                    ? 'border-[#5AACDB] bg-[#EAF6FC] text-[#5AACDB]'
                                    : 'border-[#D9D9D9] bg-white text-[#444444] hover:border-[#5AACDB]',
                            ]"
                            @click="stockInMode = 'new'"
                        >
                            New Batch (New Expiry)
                        </button>
                        <button
                            type="button"
                            :class="[
                                'h-[34px] rounded-[6px] border text-[12px] font-medium transition-colors',
                                stockInMode === 'existing'
                                    ? 'border-[#5AACDB] bg-[#EAF6FC] text-[#5AACDB]'
                                    : 'border-[#D9D9D9] bg-white text-[#444444] hover:border-[#5AACDB]',
                            ]"
                            @click="stockInMode = 'existing'"
                        >
                            Existing Batch
                        </button>
                    </div>

                    <div v-if="stockInMode === 'existing' && batches.length > 0">
                        <label for="stock-in-batch" class="mb-1.5 block text-[12px] font-medium text-[#444444]">Select Batch</label>
                        <CustomDropdown
                            id="stock-in-batch"
                            v-model="form.batch_id"
                            :options="existingBatchOptions"
                            aria-label="Select Batch"
                            size="lg"
                            full-width
                        />
                    </div>

                    <div v-else class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="new-batch-no" class="mb-1.5 block text-[12px] font-medium text-[#444444]">New Batch #</label>
                            <input
                                id="new-batch-no"
                                v-model="form.batch_number"
                                type="text"
                                placeholder="e.g. BIO-2026-C"
                                class="h-[42px] w-full rounded-[8px] border-0 bg-[#EEEEEE] px-3.5 text-[13px] text-[#444444] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                            />
                            <FormFieldError id="new-batch-no-error" :message="form.errors.batch_number" />
                        </div>

                        <div>
                            <label for="new-batch-expiry" class="mb-1.5 block text-[12px] font-medium text-[#444444]">Expiry Date</label>
                            <input
                                id="new-batch-expiry"
                                v-model="form.expiry_date"
                                type="date"
                                class="h-[42px] w-full rounded-[8px] border-0 bg-[#EEEEEE] px-3.5 text-[13px] text-[#444444] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                            />
                            <FormFieldError id="new-batch-expiry-error" :message="form.errors.expiry_date" />
                        </div>
                    </div>
                </template>

                <template v-else>
                    <div>
                        <label for="stock-out-batch" class="mb-1.5 block text-[12px] font-medium text-[#444444]">Deduct From</label>
                        <CustomDropdown
                            id="stock-out-batch"
                            v-model="form.out_batch_id"
                            :options="stockOutBatchOptions"
                            aria-label="Deduct From"
                            size="lg"
                            full-width
                        />
                    </div>
                </template>

                <div>
                    <label for="stock-adjust-qty" class="mb-1.5 block text-[12px] font-medium text-[#444444]">
                        Quantity ({{ medicine.unit }}s)
                    </label>
                    <input
                        id="stock-adjust-qty"
                        v-model="form.quantity"
                        type="number"
                        min="1"
                        step="1"
                        class="h-[42px] w-full rounded-[8px] border-0 bg-[#EEEEEE] px-4 text-[14px] text-[#444444] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                    />
                    <FormFieldError id="stock-adjust-qty-error" :message="form.errors.quantity" />
                </div>

                <div class="flex items-center justify-between rounded-[8px] bg-[#F1F4FF]/70 px-4 py-3 text-[13px]">
                    <div>
                        <p class="text-[11px] text-[#717173]">
                            {{ form.type === 'out' && selectedOutBatch ? `Batch ${selectedOutBatch.batchNumber}` : 'Total Stock' }}
                        </p>
                        <p class="font-semibold text-[#333333]">
                            {{ form.type === 'out' && selectedOutBatch ? selectedOutBatch.quantity : medicine.stock }} {{ medicine.unit }}s
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-[11px] text-[#717173]">Total After Adjustment</p>
                        <p class="font-semibold text-[#5AACDB]">{{ projectedTotalStock }} {{ medicine.unit }}s</p>
                    </div>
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
                        :disabled="form.processing || parsedQty <= 0"
                        class="inline-flex h-[38px] items-center justify-center rounded-[6px] bg-[#5AACDB] px-5 text-[13px] font-medium text-white transition-colors hover:bg-[#4B9DCA] active:bg-[#428EB9] disabled:opacity-60"
                    >
                        {{ form.processing ? 'Updating...' : 'Apply Adjustment' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
