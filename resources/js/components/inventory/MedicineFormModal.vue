<script setup lang="ts">
import FormFieldError from '@/components/auth/FormFieldError.vue';
import CustomDropdown, { type DropdownOption } from '@/components/common/CustomDropdown.vue';
import { POS_CATEGORIES } from '@/data/posCatalog';
import type { MedicineCategory, MedicineProduct } from '@/types/pos';
import { useForm } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted } from 'vue';

const props = defineProps<{
    medicine: MedicineProduct | null;
}>();

const emit = defineEmits<{
    close: [];
    success: [];
}>();

const isEditing = computed(() => Boolean(props.medicine));
const categoryOptions: DropdownOption<MedicineCategory>[] = POS_CATEGORIES.filter(
    (cat): cat is MedicineCategory => cat !== 'All',
).map((cat) => ({
    value: cat,
    label: cat,
}));

const form = useForm({
    sku: props.medicine?.sku ?? '',
    name: props.medicine?.name ?? '',
    generic_name: props.medicine?.genericName ?? '',
    dosage: props.medicine?.dosage ?? '',
    category: (props.medicine?.category ?? 'Pain Relief') as MedicineCategory,
    unit: props.medicine?.unit ?? 'tab',
    price: props.medicine ? String(props.medicine.price) : '',
    stock: props.medicine ? String(props.medicine.stock) : '0',
    reorder_level: props.medicine ? String(props.medicine.reorderLevel ?? 15) : '15',
    batch_number: '',
    expiry_date: props.medicine?.expiryDate ?? '',
    requires_prescription: props.medicine?.requiresPrescription ?? false,
});

const handleSubmit = () => {
    if (props.medicine) {
        form.transform((data) => ({
            sku: data.sku.trim().toUpperCase(),
            name: data.name,
            generic_name: data.generic_name,
            dosage: data.dosage,
            category: data.category,
            unit: data.unit,
            price: Number.parseFloat(data.price || '0'),
            reorder_level: Number.parseInt(data.reorder_level || '0', 10),
            requires_prescription: data.requires_prescription,
        })).put(route('inventory.update', { medicine: props.medicine.id }), {
            preserveScroll: true,
            onSuccess: () => {
                emit('success');
                emit('close');
            },
        });
    } else {
        form.transform((data) => ({
            sku: data.sku.trim().toUpperCase(),
            name: data.name,
            generic_name: data.generic_name,
            dosage: data.dosage,
            category: data.category,
            unit: data.unit,
            price: Number.parseFloat(data.price || '0'),
            stock: Number.parseInt(data.stock || '0', 10),
            reorder_level: Number.parseInt(data.reorder_level || '0', 10),
            batch_number: data.batch_number.trim().toUpperCase() || null,
            expiry_date: data.expiry_date || null,
            requires_prescription: data.requires_prescription,
        })).post(route('inventory.store'), {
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
        aria-labelledby="medicine-modal-title"
        class="fixed inset-0 z-50 flex items-center justify-center bg-[#333333]/50 p-4 backdrop-blur-[1px]"
        @click.self="handleBackdropClick"
    >
        <div class="max-h-[90vh] w-full max-w-[560px] overflow-y-auto rounded-[10px] border border-[#D9D9D9] bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between gap-3 border-b border-[#EEEEEE] pb-4">
                <div>
                    <h2 id="medicine-modal-title" class="text-[20px] font-semibold text-[#5AACDB]">
                        {{ isEditing ? 'Edit Medicine' : 'Add Medicine' }}
                    </h2>
                    <p class="mt-0.5 text-[12px] text-[#717173]">
                        {{ isEditing ? 'Update product details and pricing.' : 'Register a new medicine and its initial stock batch.' }}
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
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="med-sku" class="mb-1.5 block text-[12px] font-medium text-[#444444]">SKU</label>
                        <input
                            id="med-sku"
                            v-model="form.sku"
                            type="text"
                            placeholder="PD-BIO-500"
                            class="h-[42px] w-full rounded-[8px] border-0 bg-[#EEEEEE] px-4 text-[13px] text-[#444444] placeholder:text-[#B5B5B5] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                        />
                        <FormFieldError id="med-sku-error" :message="form.errors.sku" />
                    </div>

                    <div>
                        <label for="med-name" class="mb-1.5 block text-[12px] font-medium text-[#444444]">Brand Name</label>
                        <input
                            id="med-name"
                            v-model="form.name"
                            type="text"
                            placeholder="e.g. Biogesic"
                            class="h-[42px] w-full rounded-[8px] border-0 bg-[#EEEEEE] px-4 text-[13px] text-[#444444] placeholder:text-[#B5B5B5] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                        />
                        <FormFieldError id="med-name-error" :message="form.errors.name" />
                    </div>
                </div>

                <div>
                    <label for="med-generic" class="mb-1.5 block text-[12px] font-medium text-[#444444]">Generic Name</label>
                    <input
                        id="med-generic"
                        v-model="form.generic_name"
                        type="text"
                        placeholder="e.g. Paracetamol"
                        class="h-[42px] w-full rounded-[8px] border-0 bg-[#EEEEEE] px-4 text-[13px] text-[#444444] placeholder:text-[#B5B5B5] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                    />
                    <FormFieldError id="med-generic-error" :message="form.errors.generic_name" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="med-dosage" class="mb-1.5 block text-[12px] font-medium text-[#444444]">Dosage / Strength</label>
                        <input
                            id="med-dosage"
                            v-model="form.dosage"
                            type="text"
                            placeholder="e.g. 500mg"
                            class="h-[42px] w-full rounded-[8px] border-0 bg-[#EEEEEE] px-4 text-[13px] text-[#444444] placeholder:text-[#B5B5B5] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                        />
                        <FormFieldError id="med-dosage-error" :message="form.errors.dosage" />
                    </div>

                    <div>
                        <label for="med-category" class="mb-1.5 block text-[12px] font-medium text-[#444444]">Category</label>
                        <CustomDropdown
                            id="med-category"
                            v-model="form.category"
                            :options="categoryOptions"
                            aria-label="Category"
                            size="lg"
                            full-width
                            :has-error="Boolean(form.errors.category)"
                        />
                        <FormFieldError id="med-category-error" :message="form.errors.category" />
                    </div>

                    <div>
                        <label for="med-unit" class="mb-1.5 block text-[12px] font-medium text-[#444444]">Unit</label>
                        <input
                            id="med-unit"
                            v-model="form.unit"
                            type="text"
                            placeholder="tab, cap, bottle"
                            class="h-[42px] w-full rounded-[8px] border-0 bg-[#EEEEEE] px-4 text-[13px] text-[#444444] placeholder:text-[#B5B5B5] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                        />
                        <FormFieldError id="med-unit-error" :message="form.errors.unit" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="med-price" class="mb-1.5 block text-[12px] font-medium text-[#444444]">Price (₱)</label>
                        <input
                            id="med-price"
                            v-model="form.price"
                            type="number"
                            min="0.01"
                            step="0.01"
                            placeholder="0.00"
                            class="h-[42px] w-full rounded-[8px] border-0 bg-[#EEEEEE] px-4 text-[13px] text-[#444444] placeholder:text-[#B5B5B5] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                        />
                        <FormFieldError id="med-price-error" :message="form.errors.price" />
                    </div>

                    <div>
                        <label for="med-reorder" class="mb-1.5 block text-[12px] font-medium text-[#444444]">Reorder Level</label>
                        <input
                            id="med-reorder"
                            v-model="form.reorder_level"
                            type="number"
                            min="0"
                            step="1"
                            class="h-[42px] w-full rounded-[8px] border-0 bg-[#EEEEEE] px-4 text-[13px] text-[#444444] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                        />
                        <FormFieldError id="med-reorder-error" :message="form.errors.reorder_level" />
                    </div>
                </div>

                <div v-if="!isEditing" class="rounded-[8px] border border-[#D9D9D9] bg-[#F9FAFE] p-4">
                    <p class="mb-3 text-[12px] font-semibold text-[#5AACDB]">Initial Stock Batch</p>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label for="med-batch-no" class="mb-1.5 block text-[12px] font-medium text-[#444444]">Batch #</label>
                            <input
                                id="med-batch-no"
                                v-model="form.batch_number"
                                type="text"
                                placeholder="Auto (e.g. B01)"
                                class="h-[40px] w-full rounded-[8px] border-0 bg-[#EEEEEE] px-3.5 text-[13px] text-[#444444] placeholder:text-[#B5B5B5] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                            />
                            <FormFieldError id="med-batch-no-error" :message="form.errors.batch_number" />
                        </div>

                        <div>
                            <label for="med-stock" class="mb-1.5 block text-[12px] font-medium text-[#444444]">Initial Qty</label>
                            <input
                                id="med-stock"
                                v-model="form.stock"
                                type="number"
                                min="0"
                                step="1"
                                class="h-[40px] w-full rounded-[8px] border-0 bg-[#EEEEEE] px-3.5 text-[13px] text-[#444444] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                            />
                            <FormFieldError id="med-stock-error" :message="form.errors.stock" />
                        </div>

                        <div>
                            <label for="med-expiry" class="mb-1.5 block text-[12px] font-medium text-[#444444]">Expiry Date</label>
                            <input
                                id="med-expiry"
                                v-model="form.expiry_date"
                                type="date"
                                class="h-[40px] w-full rounded-[8px] border-0 bg-[#EEEEEE] px-3 text-[13px] text-[#444444] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                            />
                            <FormFieldError id="med-expiry-error" :message="form.errors.expiry_date" />
                        </div>
                    </div>
                </div>

                <p v-else class="rounded-[8px] border border-[#D9D9D9] bg-[#F1F4FF]/60 px-3.5 py-2.5 text-[12px] text-[#717173]">
                    Batch quantities and expiry dates are managed per batch in the expandable batch list or via <strong>Stock</strong>.
                </p>

                <label
                    for="med-rx"
                    class="flex h-[42px] cursor-pointer items-center justify-between rounded-[8px] border border-[#D9D9D9] bg-[#F9FAFE] px-3.5 text-[13px] font-medium text-[#444444]"
                >
                    <span>Requires Prescription (Rx)</span>
                    <input
                        id="med-rx"
                        v-model="form.requires_prescription"
                        type="checkbox"
                        class="h-4 w-4 rounded border-[#D9D9D9] accent-[#5AACDB]"
                    />
                </label>

                <div class="flex items-center justify-end gap-2.5 border-t border-[#EEEEEE] pt-4">
                    <button
                        type="button"
                        :disabled="form.processing"
                        class="inline-flex h-[38px] items-center justify-center rounded-[6px] border border-[#D9D9D9] bg-white px-5 text-[13px] font-medium text-[#444444] transition-colors hover:border-[#5AACDB] hover:text-[#5AACDB] disabled:opacity-60"
                        @click="emit('close')"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex h-[38px] items-center justify-center rounded-[6px] bg-[#5AACDB] px-5 text-[13px] font-medium text-white transition-colors hover:bg-[#4B9DCA] active:bg-[#428EB9] disabled:opacity-60"
                    >
                        {{ form.processing ? 'Saving...' : isEditing ? 'Save Changes' : 'Add Medicine' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
