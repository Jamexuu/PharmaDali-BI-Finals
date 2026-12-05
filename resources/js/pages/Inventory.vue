<script setup lang="ts">
import SuccessModal from '@/components/common/SuccessModal.vue';
import BatchFormModal from '@/components/inventory/BatchFormModal.vue';
import DeleteBatchModal from '@/components/inventory/DeleteBatchModal.vue';
import DeleteMedicineModal from '@/components/inventory/DeleteMedicineModal.vue';
import MedicineFormModal from '@/components/inventory/MedicineFormModal.vue';
import StockAdjustModal from '@/components/inventory/StockAdjustModal.vue';
import PosTopBar from '@/components/pos/PosTopBar.vue';
import { formatPeso } from '@/composables/usePosCart';
import { POS_CATEGORIES } from '@/data/posCatalog';
import type { SharedData } from '@/types';
import type { MedicineBatch, MedicineCategory, MedicineProduct } from '@/types/pos';
import { Head, usePage } from '@inertiajs/vue3';
import { ArrowUpDown, ChevronDown, ChevronLeft, ChevronRight, Layers, Pencil, Pill, Plus, Search, Trash2, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

type StockStatusFilter = 'all' | 'in_stock' | 'low_stock' | 'out_of_stock';
type BatchExpiryState = 'depleted' | 'expired' | 'expiring_soon' | 'good';

const props = defineProps<{
    medicines: MedicineProduct[];
    status?: string;
}>();

const page = usePage<SharedData>();
const currentUser = computed(() => page.props.auth.user!);

const PAGE_SIZE = 8;
const searchQuery = ref('');
const selectedCategory = ref<'All' | MedicineCategory>('All');
const stockFilter = ref<StockStatusFilter>('all');
const currentPage = ref(1);
const expandedMedicineIds = ref<number[]>([]);

const showFormModal = ref(false);
const editingMedicine = ref<MedicineProduct | null>(null);
const adjustingMedicine = ref<MedicineProduct | null>(null);
const deletingMedicine = ref<MedicineProduct | null>(null);

const batchModalTarget = ref<{ medicine: MedicineProduct; batch: MedicineBatch | null } | null>(null);
const deletingBatchTarget = ref<{ medicine: MedicineProduct; batch: MedicineBatch } | null>(null);
const successModalMessage = ref<string | null>(null);

const handleInventoryUpdated = () => {
    successModalMessage.value = props.status || 'Inventory has been updated successfully.';
};

const getStockState = (medicine: MedicineProduct): Exclude<StockStatusFilter, 'all'> => {
    if (medicine.stock === 0) {
        return 'out_of_stock';
    }

    const threshold = medicine.reorderLevel ?? 15;
    if (medicine.stock <= threshold) {
        return 'low_stock';
    }

    return 'in_stock';
};

const getBatchExpiryState = (batch: MedicineBatch): BatchExpiryState => {
    if (batch.quantity <= 0) {
        return 'depleted';
    }

    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const expiry = new Date(`${batch.expiryDate}T00:00:00`);

    if (Number.isNaN(expiry.getTime())) {
        return 'good';
    }

    const diffDays = Math.ceil((expiry.getTime() - today.getTime()) / (1000 * 60 * 60 * 24));
    if (diffDays < 0) {
        return 'expired';
    }
    if (diffDays <= 90) {
        return 'expiring_soon';
    }

    return 'good';
};

const isExpanded = (medicineId: number): boolean => expandedMedicineIds.value.includes(medicineId);

const toggleExpanded = (medicineId: number) => {
    if (isExpanded(medicineId)) {
        expandedMedicineIds.value = expandedMedicineIds.value.filter((id) => id !== medicineId);
    } else {
        expandedMedicineIds.value = [...expandedMedicineIds.value, medicineId];
    }
};

const filteredMedicines = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.medicines.filter((medicine) => {
        if (selectedCategory.value !== 'All' && medicine.category !== selectedCategory.value) {
            return false;
        }

        if (stockFilter.value !== 'all' && getStockState(medicine) !== stockFilter.value) {
            return false;
        }

        if (!query) {
            return true;
        }

        const matchesBatch = (medicine.batches ?? []).some((batch) => batch.batchNumber.toLowerCase().includes(query));

        return (
            medicine.name.toLowerCase().includes(query) ||
            medicine.genericName.toLowerCase().includes(query) ||
            medicine.sku.toLowerCase().includes(query) ||
            medicine.category.toLowerCase().includes(query) ||
            matchesBatch
        );
    });
});

const totalPages = computed(() => Math.max(1, Math.ceil(filteredMedicines.value.length / PAGE_SIZE)));

const paginatedMedicines = computed(() => {
    const start = (currentPage.value - 1) * PAGE_SIZE;
    return filteredMedicines.value.slice(start, start + PAGE_SIZE);
});

const pageNumbers = computed(() => Array.from({ length: totalPages.value }, (_, index) => index + 1));

const rangeStart = computed(() => {
    if (filteredMedicines.value.length === 0) {
        return 0;
    }

    return (currentPage.value - 1) * PAGE_SIZE + 1;
});

const rangeEnd = computed(() => Math.min(currentPage.value * PAGE_SIZE, filteredMedicines.value.length));

watch([searchQuery, selectedCategory, stockFilter], () => {
    currentPage.value = 1;
});

watch(totalPages, (nextTotal) => {
    if (currentPage.value > nextTotal) {
        currentPage.value = nextTotal;
    }
});

const setPage = (nextPage: number) => {
    currentPage.value = Math.min(Math.max(1, nextPage), totalPages.value);
};

const openCreateModal = () => {
    editingMedicine.value = null;
    showFormModal.value = true;
};

const openEditModal = (medicine: MedicineProduct) => {
    editingMedicine.value = medicine;
    showFormModal.value = true;
};

const closeFormModal = () => {
    showFormModal.value = false;
    editingMedicine.value = null;
};

const openAddBatchModal = (medicine: MedicineProduct) => {
    if (!isExpanded(medicine.id)) {
        expandedMedicineIds.value = [...expandedMedicineIds.value, medicine.id];
    }

    batchModalTarget.value = { medicine, batch: null };
};

const openEditBatchModal = (medicine: MedicineProduct, batch: MedicineBatch) => {
    batchModalTarget.value = { medicine, batch };
};

const formatExpiryDate = (value?: string | null): string => {
    if (!value) {
        return '—';
    }

    const parsed = new Date(`${value}T00:00:00`);
    if (Number.isNaN(parsed.getTime())) {
        return value;
    }

    return parsed.toLocaleDateString('en-PH', {
        year: 'numeric',
        month: 'short',
        day: '2-digit',
    });
};
</script>

<template>
    <Head title="Inventory" />

    <div class="min-h-screen bg-[#F1F4FF] font-poppins text-[#333333]">
        <PosTopBar :user="currentUser" />

        <main class="mx-auto max-w-[1440px] px-4 py-6 sm:px-6">
            <section class="flex flex-col rounded-[10px] border border-[#D9D9D9] bg-white p-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h1 class="text-[22px] font-semibold leading-tight text-[#5AACDB]">Inventory</h1>
                        <p class="mt-0.5 text-[12px] text-[#717173]">
                            Manage medicines, batch lots, expiry dates, and pricing. Click any row to inspect or add batches.
                        </p>
                    </div>

                    <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                        <div class="relative w-full sm:w-[280px]">
                            <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#717173]" />
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Search medicine, SKU, or batch #..."
                                aria-label="Search inventory"
                                class="h-[40px] w-full rounded-[8px] border-0 bg-[#EEEEEE] pl-10 pr-9 text-[13px] text-[#444444] transition-all placeholder:text-[#B5B5B5] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                            />
                            <button
                                v-if="searchQuery"
                                type="button"
                                aria-label="Clear search"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-[#717173] hover:text-[#444444]"
                                @click="searchQuery = ''"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>

                        <select
                            v-model="stockFilter"
                            aria-label="Filter by stock status"
                            class="h-[40px] rounded-[8px] border-0 bg-[#EEEEEE] px-3.5 text-[13px] text-[#444444] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                        >
                            <option value="all">All Stock Status</option>
                            <option value="in_stock">In Stock</option>
                            <option value="low_stock">Low Stock</option>
                            <option value="out_of_stock">Out of Stock</option>
                        </select>

                        <button
                            type="button"
                            class="inline-flex h-[40px] shrink-0 items-center justify-center gap-1.5 rounded-[6px] bg-[#5AACDB] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#4B9DCA] active:bg-[#428EB9]"
                            @click="openCreateModal"
                        >
                            <Plus class="h-4 w-4" :stroke-width="2.2" />
                            <span>Add Medicine</span>
                        </button>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <button
                        v-for="category in POS_CATEGORIES"
                        :key="category"
                        type="button"
                        :class="[
                            'rounded-[6px] border px-3 py-1.5 text-[12px] font-medium transition-colors',
                            selectedCategory === category
                                ? 'border-[#5AACDB] bg-[#5AACDB] text-white'
                                : 'border-[#D9D9D9] bg-white text-[#444444] hover:border-[#5AACDB] hover:text-[#5AACDB]',
                        ]"
                        @click="selectedCategory = category"
                    >
                        {{ category }}
                    </button>
                </div>

                <div v-if="paginatedMedicines.length > 0" class="mt-5 overflow-x-auto rounded-[8px] border border-[#D9D9D9]">
                    <table class="w-full min-w-[900px] border-collapse text-left text-[13px]">
                        <thead>
                            <tr class="border-b border-[#D9D9D9] bg-[#EAF6FC] text-[12px] font-semibold text-[#333333]">
                                <th class="w-[44px] px-3 py-3 text-center"></th>
                                <th class="px-4 py-3">SKU</th>
                                <th class="px-4 py-3">Medicine</th>
                                <th class="px-4 py-3">Category</th>
                                <th class="px-4 py-3">Type</th>
                                <th class="px-4 py-3 text-center">Price</th>
                                <th class="px-4 py-3">Total Stock</th>
                                <th class="px-4 py-3">Nearest Expiry</th>
                                <th class="px-4 py-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEEEEE] bg-white">
                            <template v-for="medicine in paginatedMedicines" :key="medicine.id">
                                <tr
                                    :class="[
                                        'transition-colors',
                                        isExpanded(medicine.id) ? 'bg-[#F6FAFE]' : 'hover:bg-[#F9FAFE]',
                                    ]"
                                >
                                    <td class="px-3 py-3.5 text-center">
                                        <button
                                            type="button"
                                            :aria-expanded="isExpanded(medicine.id)"
                                            :aria-label="`Toggle batches for ${medicine.name}`"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-[6px] text-[#717173] transition-colors hover:bg-[#EAF6FC] hover:text-[#5AACDB]"
                                            @click="toggleExpanded(medicine.id)"
                                        >
                                            <ChevronDown
                                                :class="[
                                                    'h-4 w-4 transition-transform',
                                                    isExpanded(medicine.id) ? 'rotate-180 text-[#5AACDB]' : '',
                                                ]"
                                            />
                                        </button>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 font-medium text-[#717173]">{{ medicine.sku }}</td>
                                    <td class="px-4 py-3.5">
                                        <p class="font-semibold text-[#333333]">{{ medicine.name }}</p>
                                        <p class="text-[12px] text-[#717173]">{{ medicine.genericName }} &middot; {{ medicine.dosage }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-[#444444]">{{ medicine.category }}</td>
                                    <td
                                        :class="[
                                            'whitespace-nowrap px-4 py-3.5 font-medium',
                                            medicine.requiresPrescription ? 'text-[#F33E3E]' : 'text-[#444444]',
                                        ]"
                                    >
                                        {{ medicine.requiresPrescription ? 'Rx' : 'OTC' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-left font-semibold text-[#5AACDB]">
                                        {{ formatPeso(medicine.price) }}
                                        <span class="text-[11px] font-normal text-[#717173]">/ {{ medicine.unit }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        <div class="flex items-center gap-2">
                                            <span class="font-semibold text-[#333333]">{{ medicine.stock }}</span>
                                            <span
                                                :class="[
                                                    'rounded-full px-2 py-0.5 text-[10px] font-semibold',
                                                    getStockState(medicine) === 'out_of_stock'
                                                        ? 'bg-[#FFF5F5] text-[#D92D20]'
                                                        : getStockState(medicine) === 'low_stock'
                                                          ? 'bg-amber-50 text-amber-700'
                                                          : 'bg-emerald-50 text-emerald-700',
                                                ]"
                                            >
                                                {{
                                                    getStockState(medicine) === 'out_of_stock'
                                                        ? 'Out of Stock'
                                                        : getStockState(medicine) === 'low_stock'
                                                          ? 'Low Stock'
                                                          : 'In Stock'
                                                }}
                                            </span>
                                        </div>
                                        <button
                                            type="button"
                                            class="mt-1 inline-flex items-center gap-1 text-[11px] font-medium text-[#5AACDB] hover:underline"
                                            @click="toggleExpanded(medicine.id)"
                                        >
                                            <Layers class="h-3 w-3" />
                                            <span>
                                                {{ (medicine.batches ?? []).length }}
                                                {{ (medicine.batches ?? []).length === 1 ? 'batch' : 'batches' }}
                                            </span>
                                        </button>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-[#444444]">
                                        {{ formatExpiryDate(medicine.expiryDate) }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <button
                                                type="button"
                                                title="Adjust stock"
                                                class="inline-flex h-[32px] items-center gap-1 rounded-[6px] border border-[#5AACDB]/40 bg-[#EAF6FC]/70 px-2.5 text-[12px] font-medium text-[#5AACDB] transition-colors hover:bg-[#5AACDB] hover:text-white"
                                                @click="adjustingMedicine = medicine"
                                            >
                                                <ArrowUpDown class="h-3.5 w-3.5" />
                                                <span>Stock</span>
                                            </button>
                                            <button
                                                type="button"
                                                :aria-label="`Edit ${medicine.name}`"
                                                title="Edit medicine"
                                                class="inline-flex h-[32px] w-[32px] items-center justify-center rounded-[6px] border border-[#D9D9D9] bg-white text-[#444444] transition-colors hover:border-[#5AACDB] hover:text-[#5AACDB]"
                                                @click="openEditModal(medicine)"
                                            >
                                                <Pencil class="h-3.5 w-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                :aria-label="`Delete ${medicine.name}`"
                                                title="Delete medicine"
                                                class="inline-flex h-[32px] w-[32px] items-center justify-center rounded-[6px] border border-[#F33E3E]/30 bg-[#FFF5F5] text-[#D92D20] transition-colors hover:border-[#F33E3E] hover:bg-[#F33E3E] hover:text-white"
                                                @click="deletingMedicine = medicine"
                                            >
                                                <Trash2 class="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <tr v-if="isExpanded(medicine.id)" class="bg-[#F9FAFE]">
                                    <td colspan="9" class="px-6 py-4">
                                        <div class="rounded-[8px] border border-[#D9D9D9] bg-white p-4">
                                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EEEEEE] pb-3">
                                                <div>
                                                    <h3 class="text-[13px] font-semibold text-[#333333]">
                                                        Batch Stocks &mdash; {{ medicine.name }} ({{ medicine.dosage }})
                                                    </h3>
                                                    <p class="text-[11px] text-[#717173]">
                                                        Sorted earliest expiry first (FEFO). POS checkout deducts from the soonest-expiring batch first.
                                                    </p>
                                                </div>

                                                <button
                                                    type="button"
                                                    class="inline-flex h-[32px] items-center gap-1 rounded-[6px] bg-[#5AACDB] px-3 text-[12px] font-medium text-white transition-colors hover:bg-[#4B9DCA]"
                                                    @click="openAddBatchModal(medicine)"
                                                >
                                                    <Plus class="h-3.5 w-3.5" />
                                                    <span>Add Batch</span>
                                                </button>
                                            </div>

                                            <div v-if="(medicine.batches ?? []).length > 0" class="mt-3 overflow-x-auto">
                                                <table class="w-full border-collapse text-left text-[12px]">
                                                    <thead>
                                                        <tr class="border-b border-[#EEEEEE] text-[11px] font-semibold uppercase tracking-wide text-[#717173]">
                                                            <th class="py-2 pr-4">Batch #</th>
                                                            <th class="px-4 py-2">Expiry Date</th>
                                                            <th class="px-4 py-2">Status</th>
                                                            <th class="px-4 py-2">Quantity</th>
                                                            <th class="px-4 py-2">Received</th>
                                                            <th class="py-2 pl-4 text-right">Batch Actions</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-[#F1F4FF]">
                                                        <tr v-for="batch in medicine.batches" :key="batch.id">
                                                            <td class="whitespace-nowrap py-2.5 pr-4 font-semibold text-[#333333]">
                                                                {{ batch.batchNumber }}
                                                            </td>
                                                            <td class="whitespace-nowrap px-4 py-2.5 text-[#444444]">
                                                                {{ formatExpiryDate(batch.expiryDate) }}
                                                            </td>
                                                            <td class="whitespace-nowrap px-4 py-2.5">
                                                                <span
                                                                    :class="[
                                                                        'rounded-full px-2 py-0.5 text-[10px] font-semibold',
                                                                        getBatchExpiryState(batch) === 'expired'
                                                                            ? 'bg-[#FFF5F5] text-[#D92D20]'
                                                                            : getBatchExpiryState(batch) === 'expiring_soon'
                                                                              ? 'bg-amber-50 text-amber-700'
                                                                              : getBatchExpiryState(batch) === 'depleted'
                                                                                ? 'bg-[#EEEEEE] text-[#717173]'
                                                                                : 'bg-emerald-50 text-emerald-700',
                                                                    ]"
                                                                >
                                                                    {{
                                                                        getBatchExpiryState(batch) === 'expired'
                                                                            ? 'Expired'
                                                                            : getBatchExpiryState(batch) === 'expiring_soon'
                                                                              ? 'Expiring Soon'
                                                                              : getBatchExpiryState(batch) === 'depleted'
                                                                                ? 'Depleted'
                                                                                : 'Good'
                                                                    }}
                                                                </span>
                                                            </td>
                                                            <td class="whitespace-nowrap px-4 py-2.5 font-semibold text-[#5AACDB]">
                                                                {{ batch.quantity }} {{ medicine.unit }}s
                                                            </td>
                                                            <td class="whitespace-nowrap px-4 py-2.5 text-[#717173]">
                                                                {{ formatExpiryDate(batch.receivedAt) }}
                                                            </td>
                                                            <td class="whitespace-nowrap py-2.5 pl-4 text-right">
                                                                <div class="inline-flex items-center gap-1.5">
                                                                    <button
                                                                        type="button"
                                                                        class="inline-flex h-[28px] items-center gap-1 rounded-[5px] border border-[#D9D9D9] bg-white px-2 text-[11px] font-medium text-[#444444] transition-colors hover:border-[#5AACDB] hover:text-[#5AACDB]"
                                                                        @click="openEditBatchModal(medicine, batch)"
                                                                    >
                                                                        <Pencil class="h-3 w-3" />
                                                                        <span>Edit</span>
                                                                    </button>
                                                                    <button
                                                                        type="button"
                                                                        class="inline-flex h-[28px] items-center gap-1 rounded-[5px] border border-[#F33E3E]/30 bg-[#FFF5F5] px-2 text-[11px] font-medium text-[#D92D20] transition-colors hover:border-[#F33E3E] hover:bg-[#F33E3E] hover:text-white"
                                                                        @click="deletingBatchTarget = { medicine, batch }"
                                                                    >
                                                                        <Trash2 class="h-3 w-3" />
                                                                        <span>Remove</span>
                                                                    </button>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>

                                            <div v-else class="mt-3 rounded-[6px] border border-dashed border-[#D9D9D9] py-6 text-center text-[12px] text-[#717173]">
                                                No batches recorded yet. Click <strong>+ Add Batch</strong> to add stock with an expiry date.
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div
                    v-else
                    class="mt-5 flex flex-col items-center justify-center rounded-[10px] border border-dashed border-[#D9D9D9] bg-[#F1F4FF]/40 px-4 py-14 text-center"
                >
                    <Pill class="h-8 w-8 text-[#5AACDB]" />
                    <p class="mt-2.5 text-[14px] font-medium text-[#333333]">No medicines found</p>
                    <p class="mt-1 text-[12px] text-[#717173]">Adjust your filters or add a new medicine to the inventory.</p>
                </div>

                <div class="mt-5 flex flex-col items-center justify-between gap-3 border-t border-[#EEEEEE] pt-4 sm:flex-row">
                    <p class="text-[12px] text-[#717173]">
                        Showing
                        <span class="font-medium text-[#333333]">{{ rangeStart }}</span>
                        &ndash;
                        <span class="font-medium text-[#333333]">{{ rangeEnd }}</span>
                        of
                        <span class="font-medium text-[#333333]">{{ filteredMedicines.length }}</span>
                        medicines
                    </p>

                    <nav aria-label="Inventory pagination" class="flex items-center gap-1.5">
                        <button
                            type="button"
                            :disabled="currentPage <= 1"
                            aria-label="Previous page"
                            class="inline-flex h-[32px] items-center gap-1 rounded-[6px] border border-[#D9D9D9] bg-white px-2.5 text-[12px] font-medium text-[#444444] transition-colors hover:border-[#5AACDB] hover:text-[#5AACDB] disabled:cursor-not-allowed disabled:opacity-45"
                            @click="setPage(currentPage - 1)"
                        >
                            <ChevronLeft class="h-3.5 w-3.5" />
                            <span>Prev</span>
                        </button>

                        <button
                            v-for="pageNum in pageNumbers"
                            :key="pageNum"
                            type="button"
                            :aria-current="pageNum === currentPage ? 'page' : undefined"
                            :class="[
                                'inline-flex h-[32px] min-w-[32px] items-center justify-center rounded-[6px] border px-2 text-[12px] font-medium transition-colors',
                                pageNum === currentPage
                                    ? 'border-[#5AACDB] bg-[#5AACDB] text-white'
                                    : 'border-[#D9D9D9] bg-white text-[#444444] hover:border-[#5AACDB] hover:text-[#5AACDB]',
                            ]"
                            @click="setPage(pageNum)"
                        >
                            {{ pageNum }}
                        </button>

                        <button
                            type="button"
                            :disabled="currentPage >= totalPages"
                            aria-label="Next page"
                            class="inline-flex h-[32px] items-center gap-1 rounded-[6px] border border-[#D9D9D9] bg-white px-2.5 text-[12px] font-medium text-[#444444] transition-colors hover:border-[#5AACDB] hover:text-[#5AACDB] disabled:cursor-not-allowed disabled:opacity-45"
                            @click="setPage(currentPage + 1)"
                        >
                            <span>Next</span>
                            <ChevronRight class="h-3.5 w-3.5" />
                        </button>
                    </nav>
                </div>
            </section>
        </main>

        <MedicineFormModal v-if="showFormModal" :medicine="editingMedicine" @close="closeFormModal" @success="handleInventoryUpdated" />
        <StockAdjustModal
            v-if="adjustingMedicine"
            :medicine="adjustingMedicine"
            @close="adjustingMedicine = null"
            @success="handleInventoryUpdated"
        />
        <DeleteMedicineModal
            v-if="deletingMedicine"
            :medicine="deletingMedicine"
            @close="deletingMedicine = null"
            @success="handleInventoryUpdated"
        />
        <BatchFormModal
            v-if="batchModalTarget"
            :medicine="batchModalTarget.medicine"
            :batch="batchModalTarget.batch"
            @close="batchModalTarget = null"
            @success="handleInventoryUpdated"
        />
        <DeleteBatchModal
            v-if="deletingBatchTarget"
            :medicine="deletingBatchTarget.medicine"
            :batch="deletingBatchTarget.batch"
            @close="deletingBatchTarget = null"
            @success="handleInventoryUpdated"
        />

        <SuccessModal
            v-if="successModalMessage"
            title="Inventory Updated"
            :message="successModalMessage"
            primary-label="OK"
            @close="successModalMessage = null"
        />
    </div>
</template>
