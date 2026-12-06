<script setup lang="ts">
import CustomDropdown, { type DropdownOption } from '@/components/common/CustomDropdown.vue';
import PosReceiptModal from '@/components/pos/PosReceiptModal.vue';
import PosTopBar from '@/components/pos/PosTopBar.vue';
import { formatPeso } from '@/composables/usePosCart';
import type { SharedData } from '@/types';
import type { CustomerDiscountType, PaymentMethod, TransactionRecord, TransactionSummary } from '@/types/pos';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Banknote,
    Calendar,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    CreditCard,
    Layers,
    ReceiptText,
    Search,
    ShoppingCart,
    Smartphone,
    TrendingUp,
    Wallet,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

type DateRangeFilter = 'all' | 'today' | 'last_7_days' | 'last_30_days';

const props = defineProps<{
    transactions: TransactionRecord[];
    summary: TransactionSummary;
}>();

const page = usePage<SharedData>();
const currentUser = computed(() => page.props.auth.user!);

const PAGE_SIZE = 10;
const searchQuery = ref('');
const paymentFilter = ref<'all' | PaymentMethod>('all');
const discountFilter = ref<'all' | CustomerDiscountType>('all');
const dateRangeFilter = ref<DateRangeFilter>('all');

const paymentFilterOptions: DropdownOption<'all' | PaymentMethod>[] = [
    { value: 'all', label: 'All Payments' },
    { value: 'cash', label: 'Cash' },
    { value: 'gcash', label: 'GCash' },
    { value: 'card', label: 'Card' },
];

const discountFilterOptions: DropdownOption<'all' | CustomerDiscountType>[] = [
    { value: 'all', label: 'All Customers' },
    { value: 'regular', label: 'Regular' },
    { value: 'senior_pwd', label: 'Senior / PWD' },
];

const dateRangeFilterOptions: DropdownOption<DateRangeFilter>[] = [
    { value: 'all', label: 'All Dates' },
    { value: 'today', label: 'Today' },
    { value: 'last_7_days', label: 'Last 7 Days' },
    { value: 'last_30_days', label: 'Last 30 Days' },
];
const currentPage = ref(1);
const expandedTransactionIds = ref<number[]>([]);
const selectedReceipt = ref<TransactionRecord | null>(null);

const isExpanded = (transactionId: number): boolean => expandedTransactionIds.value.includes(transactionId);

const toggleExpanded = (transactionId: number) => {
    if (isExpanded(transactionId)) {
        expandedTransactionIds.value = expandedTransactionIds.value.filter((id) => id !== transactionId);
    } else {
        expandedTransactionIds.value = [...expandedTransactionIds.value, transactionId];
    }
};

const matchesDateRange = (transaction: TransactionRecord, range: DateRangeFilter): boolean => {
    if (range === 'all') {
        return true;
    }

    if (!transaction.transactedDate) {
        return false;
    }

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const txDate = new Date(`${transaction.transactedDate}T00:00:00`);
    if (Number.isNaN(txDate.getTime())) {
        return false;
    }

    const diffDays = Math.floor((today.getTime() - txDate.getTime()) / (1000 * 60 * 60 * 24));

    if (range === 'today') {
        return diffDays === 0;
    }
    if (range === 'last_7_days') {
        return diffDays >= 0 && diffDays < 7;
    }
    if (range === 'last_30_days') {
        return diffDays >= 0 && diffDays < 30;
    }

    return true;
};

const filteredTransactions = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.transactions.filter((transaction) => {
        if (paymentFilter.value !== 'all' && transaction.paymentMethod !== paymentFilter.value) {
            return false;
        }

        if (discountFilter.value !== 'all' && transaction.discountType !== discountFilter.value) {
            return false;
        }

        if (!matchesDateRange(transaction, dateRangeFilter.value)) {
            return false;
        }

        if (!query) {
            return true;
        }

        const matchesItem = transaction.items.some(
            (item) =>
                item.name.toLowerCase().includes(query) ||
                item.sku.toLowerCase().includes(query) ||
                (item.genericName ?? '').toLowerCase().includes(query) ||
                (item.category ?? '').toLowerCase().includes(query),
        );

        return (
            transaction.referenceNo.toLowerCase().includes(query) ||
            transaction.cashierName.toLowerCase().includes(query) ||
            transaction.cashierAdminId.toLowerCase().includes(query) ||
            matchesItem
        );
    });
});

const hasActiveFilters = computed(
    () =>
        searchQuery.value.trim().length > 0 ||
        paymentFilter.value !== 'all' ||
        discountFilter.value !== 'all' ||
        dateRangeFilter.value !== 'all',
);

const resetFilters = () => {
    searchQuery.value = '';
    paymentFilter.value = 'all';
    discountFilter.value = 'all';
    dateRangeFilter.value = 'all';
};

const filteredRevenue = computed(() =>
    Math.round((filteredTransactions.value.reduce((sum, tx) => sum + tx.total, 0) + Number.EPSILON) * 100) / 100,
);

const totalPages = computed(() => Math.max(1, Math.ceil(filteredTransactions.value.length / PAGE_SIZE)));

const paginatedTransactions = computed(() => {
    const start = (currentPage.value - 1) * PAGE_SIZE;
    return filteredTransactions.value.slice(start, start + PAGE_SIZE);
});

const pageNumbers = computed(() => Array.from({ length: totalPages.value }, (_, index) => index + 1));

const rangeStart = computed(() => {
    if (filteredTransactions.value.length === 0) {
        return 0;
    }

    return (currentPage.value - 1) * PAGE_SIZE + 1;
});

const rangeEnd = computed(() => Math.min(currentPage.value * PAGE_SIZE, filteredTransactions.value.length));

watch([searchQuery, paymentFilter, discountFilter, dateRangeFilter], () => {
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

const paymentLabel = (method: PaymentMethod): string => {
    if (method === 'gcash') {
        return 'GCash';
    }
    if (method === 'card') {
        return 'Card';
    }
    return 'Cash';
};
</script>

<template>
    <Head title="Transactions" />

    <div class="min-h-screen bg-[#F1F4FF] font-poppins text-[#333333]">
        <PosTopBar :user="currentUser" />

        <main class="mx-auto max-w-[1440px] space-y-5 px-4 py-6 sm:px-6">
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-[10px] border border-[#D9D9D9] bg-white p-4">
                    <div class="flex items-center justify-between">
                        <p class="text-[12px] font-medium text-[#717173]">Total Revenue</p>
                        <div class="flex h-8 w-8 items-center justify-center rounded-[8px] bg-[#EAF6FC] text-[#5AACDB]">
                            <Wallet class="h-4 w-4" />
                        </div>
                    </div>
                    <p class="mt-2 text-[22px] font-semibold leading-tight text-[#333333]">
                        {{ formatPeso(summary.totalRevenue) }}
                    </p>
                    <p class="mt-1 text-[11px] text-[#717173]">
                        {{ summary.totalItemsSold }} {{ summary.totalItemsSold === 1 ? 'unit' : 'units' }} sold overall
                    </p>
                </div>

                <div class="rounded-[10px] border border-[#D9D9D9] bg-white p-4">
                    <div class="flex items-center justify-between">
                        <p class="text-[12px] font-medium text-[#717173]">Today's Sales</p>
                        <div class="flex h-8 w-8 items-center justify-center rounded-[8px] bg-emerald-50 text-emerald-600">
                            <Calendar class="h-4 w-4" />
                        </div>
                    </div>
                    <p class="mt-2 text-[22px] font-semibold leading-tight text-[#333333]">
                        {{ formatPeso(summary.todayRevenue) }}
                    </p>
                    <p class="mt-1 text-[11px] text-[#717173]">
                        {{ summary.todayTransactions }} {{ summary.todayTransactions === 1 ? 'sale' : 'sales' }} today
                    </p>
                </div>

                <div class="rounded-[10px] border border-[#D9D9D9] bg-white p-4">
                    <div class="flex items-center justify-between">
                        <p class="text-[12px] font-medium text-[#717173]">Total Transactions</p>
                        <div class="flex h-8 w-8 items-center justify-center rounded-[8px] bg-[#EAF6FC] text-[#5AACDB]">
                            <ReceiptText class="h-4 w-4" />
                        </div>
                    </div>
                    <p class="mt-2 text-[22px] font-semibold leading-tight text-[#333333]">
                        {{ summary.totalTransactions }}
                    </p>
                    <p class="mt-1 text-[11px] text-[#717173]">Completed POS checkouts</p>
                </div>

                <div class="rounded-[10px] border border-[#D9D9D9] bg-white p-4">
                    <div class="flex items-center justify-between">
                        <p class="text-[12px] font-medium text-[#717173]">Average Order Value</p>
                        <div class="flex h-8 w-8 items-center justify-center rounded-[8px] bg-amber-50 text-amber-600">
                            <TrendingUp class="h-4 w-4" />
                        </div>
                    </div>
                    <p class="mt-2 text-[22px] font-semibold leading-tight text-[#333333]">
                        {{ formatPeso(summary.averageOrderValue) }}
                    </p>
                    <p class="mt-1 text-[11px] text-[#717173]">Mean revenue per receipt</p>
                </div>
            </section>

            <section class="flex flex-col rounded-[10px] border border-[#D9D9D9] bg-white p-5">
                <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                    <div class="min-w-0">
                        <h1 class="text-[22px] font-semibold leading-tight text-[#5AACDB]">Transactions</h1>
                        <p class="mt-0.5 text-[12px] text-[#717173]">
                            Inspect recorded POS sales, line items, VAT/discounts, and reprint receipts. Click any row to expand.
                        </p>
                    </div>

                    <div class="flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center xl:shrink-0 xl:flex-nowrap">
                        <div class="relative w-full sm:min-w-[220px] sm:flex-1 xl:w-[250px] xl:flex-none">
                            <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#717173]" />
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Search ref #, cashier, or item..."
                                aria-label="Search transactions"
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

                        <CustomDropdown
                            v-model="paymentFilter"
                            :options="paymentFilterOptions"
                            aria-label="Filter by payment method"
                            class="w-full sm:w-[145px]"
                        />

                        <CustomDropdown
                            v-model="discountFilter"
                            :options="discountFilterOptions"
                            aria-label="Filter by customer type"
                            class="w-full sm:w-[150px]"
                        />

                        <CustomDropdown
                            v-model="dateRangeFilter"
                            :options="dateRangeFilterOptions"
                            aria-label="Filter by date range"
                            class="w-full sm:w-[135px]"
                        />
                    </div>
                </div>

                <div
                    v-if="hasActiveFilters"
                    class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-[8px] border border-[#EAF6FC] bg-[#F6FAFE] px-3.5 py-2 text-[12px]"
                >
                    <p class="text-[#444444]">
                        Showing <span class="font-semibold text-[#333333]">{{ filteredTransactions.length }}</span> matching
                        {{ filteredTransactions.length === 1 ? 'transaction' : 'transactions' }} totaling
                        <span class="font-semibold text-[#5AACDB]">{{ formatPeso(filteredRevenue) }}</span>
                    </p>
                    <button
                        type="button"
                        class="font-medium text-[#5AACDB] transition-colors hover:text-[#4B9DCA] hover:underline"
                        @click="resetFilters"
                    >
                        Reset Filters
                    </button>
                </div>

                <div v-if="paginatedTransactions.length > 0" class="mt-5 overflow-x-auto rounded-[8px] border border-[#D9D9D9]">
                    <table class="w-full min-w-[920px] border-collapse text-left text-[13px]">
                        <thead>
                            <tr class="border-b border-[#D9D9D9] bg-[#EAF6FC] text-[12px] font-semibold text-[#333333]">
                                <th class="w-[44px] px-3 py-3 text-center"></th>
                                <th class="px-4 py-3">Reference #</th>
                                <th class="px-4 py-3">Date &amp; Time</th>
                                <th class="px-4 py-3">Cashier</th>
                                <th class="px-4 py-3">Items</th>
                                <th class="px-4 py-3">Customer</th>
                                <th class="px-4 py-3">Payment</th>
                                <th class="px-4 py-3 text-right">Total</th>
                                <th class="px-4 py-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EEEEEE] bg-white">
                            <template v-for="tx in paginatedTransactions" :key="tx.id">
                                <tr
                                    :class="[
                                        'transition-colors',
                                        isExpanded(tx.id) ? 'bg-[#F6FAFE]' : 'hover:bg-[#F9FAFE]',
                                    ]"
                                >
                                    <td class="px-3 py-3.5 text-center">
                                        <button
                                            type="button"
                                            :aria-expanded="isExpanded(tx.id)"
                                            :aria-label="`Toggle items for ${tx.referenceNo}`"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-[6px] text-[#717173] transition-colors hover:bg-[#EAF6FC] hover:text-[#5AACDB]"
                                            @click="toggleExpanded(tx.id)"
                                        >
                                            <ChevronDown
                                                :class="[
                                                    'h-4 w-4 transition-transform',
                                                    isExpanded(tx.id) ? 'rotate-180 text-[#5AACDB]' : '',
                                                ]"
                                            />
                                        </button>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-[#333333]">
                                        {{ tx.referenceNo }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-[#444444]">
                                        {{ tx.completedAt }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        <p class="font-medium text-[#333333]">{{ tx.cashierName }}</p>
                                        <p class="text-[11px] font-medium text-[#5AACDB]">{{ tx.cashierAdminId }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        <p class="font-semibold text-[#333333]">
                                            {{ tx.itemsCount }} {{ tx.itemsCount === 1 ? 'unit' : 'units' }}
                                        </p>
                                        <button
                                            type="button"
                                            class="mt-0.5 inline-flex items-center gap-1 text-[11px] font-medium text-[#5AACDB] hover:underline"
                                            @click="toggleExpanded(tx.id)"
                                        >
                                            <Layers class="h-3 w-3" />
                                            <span>
                                                {{ tx.items.length }} {{ tx.items.length === 1 ? 'line item' : 'line items' }}
                                            </span>
                                        </button>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        <span
                                            :class="[
                                                'rounded-full px-2.5 py-0.5 text-[11px] font-semibold',
                                                tx.discountType === 'senior_pwd'
                                                    ? 'bg-amber-50 text-amber-700'
                                                    : 'bg-[#F1F4FF] text-[#444444]',
                                            ]"
                                        >
                                            {{ tx.discountType === 'senior_pwd' ? 'Senior / PWD' : 'Regular' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        <span
                                            :class="[
                                                'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold',
                                                tx.paymentMethod === 'cash'
                                                    ? 'bg-emerald-50 text-emerald-700'
                                                    : tx.paymentMethod === 'gcash'
                                                      ? 'bg-[#EAF6FC] text-[#5AACDB]'
                                                      : 'bg-indigo-50 text-indigo-700',
                                            ]"
                                        >
                                            <Banknote v-if="tx.paymentMethod === 'cash'" class="h-3 w-3" />
                                            <Smartphone v-else-if="tx.paymentMethod === 'gcash'" class="h-3 w-3" />
                                            <CreditCard v-else class="h-3 w-3" />
                                            <span>{{ paymentLabel(tx.paymentMethod) }}</span>
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-right font-semibold text-[#5AACDB]">
                                        {{ formatPeso(tx.total) }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-center">
                                        <button
                                            type="button"
                                            class="inline-flex h-[32px] items-center gap-1.5 rounded-[6px] border border-[#5AACDB]/40 bg-[#EAF6FC]/70 px-3 text-[12px] font-medium text-[#5AACDB] transition-colors hover:bg-[#5AACDB] hover:text-white"
                                            @click="selectedReceipt = tx"
                                        >
                                            <ReceiptText class="h-3.5 w-3.5" />
                                            <span>Receipt</span>
                                        </button>
                                    </td>
                                </tr>

                                <tr v-if="isExpanded(tx.id)" class="bg-[#F9FAFE]">
                                    <td colspan="9" class="px-6 py-4">
                                        <div class="rounded-[8px] border border-[#D9D9D9] bg-white p-4">
                                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EEEEEE] pb-3">
                                                <div>
                                                    <h3 class="text-[13px] font-semibold text-[#333333]">
                                                        Purchased Items &mdash; {{ tx.referenceNo }}
                                                    </h3>
                                                    <p class="text-[11px] text-[#717173]">
                                                        Snapshot of item prices and categories captured at checkout.
                                                    </p>
                                                </div>

                                                <button
                                                    type="button"
                                                    class="inline-flex h-[30px] items-center gap-1 rounded-[6px] bg-[#5AACDB] px-3 text-[12px] font-medium text-white transition-colors hover:bg-[#4B9DCA]"
                                                    @click="selectedReceipt = tx"
                                                >
                                                    <ReceiptText class="h-3.5 w-3.5" />
                                                    <span>View Receipt</span>
                                                </button>
                                            </div>

                                            <div class="mt-3 overflow-x-auto">
                                                <table class="w-full border-collapse text-left text-[12px]">
                                                    <thead>
                                                        <tr class="border-b border-[#EEEEEE] text-[11px] font-semibold uppercase tracking-wide text-[#717173]">
                                                            <th class="py-2 pr-4">SKU</th>
                                                            <th class="px-4 py-2">Medicine</th>
                                                            <th class="px-4 py-2">Category</th>
                                                            <th class="px-4 py-2">Type</th>
                                                            <th class="px-4 py-2 text-right">Unit Price</th>
                                                            <th class="px-4 py-2 text-right">Qty</th>
                                                            <th class="py-2 pl-4 text-right">Line Total</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-[#F1F4FF]">
                                                        <tr v-for="item in tx.items" :key="item.itemId ?? item.id">
                                                            <td class="whitespace-nowrap py-2.5 pr-4 font-medium text-[#717173]">
                                                                {{ item.sku }}
                                                            </td>
                                                            <td class="px-4 py-2.5">
                                                                <p class="font-semibold text-[#333333]">{{ item.name }}</p>
                                                                <p class="text-[11px] text-[#717173]">
                                                                    {{ item.genericName ? `${item.genericName} · ` : '' }}{{ item.dosage }}
                                                                </p>
                                                            </td>
                                                            <td class="whitespace-nowrap px-4 py-2.5 text-[#444444]">
                                                                {{ item.category || '—' }}
                                                            </td>
                                                            <td
                                                                :class="[
                                                                    'whitespace-nowrap px-4 py-2.5 font-medium',
                                                                    item.requiresPrescription ? 'text-[#F33E3E]' : 'text-[#444444]',
                                                                ]"
                                                            >
                                                                {{ item.requiresPrescription ? 'Rx' : 'OTC' }}
                                                            </td>
                                                            <td class="whitespace-nowrap px-4 py-2.5 text-right text-[#444444]">
                                                                {{ formatPeso(item.price) }}
                                                                <span class="text-[10px] text-[#717173]">/ {{ item.unit }}</span>
                                                            </td>
                                                            <td class="whitespace-nowrap px-4 py-2.5 text-right font-semibold text-[#333333]">
                                                                {{ item.quantity }}
                                                            </td>
                                                            <td class="whitespace-nowrap py-2.5 pl-4 text-right font-semibold text-[#5AACDB]">
                                                                {{ formatPeso(item.lineTotal) }}
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>

                                            <div class="mt-3 flex flex-wrap items-center justify-end gap-x-6 gap-y-1.5 border-t border-[#EEEEEE] pt-3 text-[12px] text-[#444444]">
                                                <span>
                                                    Subtotal: <strong class="text-[#333333]">{{ formatPeso(tx.subtotal) }}</strong>
                                                </span>
                                                <span v-if="tx.discountAmount > 0" class="text-[#F33E3E]">
                                                    Discount: <strong>-{{ formatPeso(tx.discountAmount) }}</strong>
                                                </span>
                                                <span class="text-[#717173]">
                                                    {{ tx.discountType === 'senior_pwd' ? 'VAT (Exempt)' : 'VAT (12% Incl.)' }}:
                                                    <strong>{{ formatPeso(tx.vatAmount) }}</strong>
                                                </span>
                                                <template v-if="tx.paymentMethod === 'cash'">
                                                    <span class="text-[#717173]">
                                                        Tendered: <strong class="text-[#333333]">{{ formatPeso(tx.cashTendered) }}</strong>
                                                    </span>
                                                    <span class="text-emerald-700">
                                                        Change: <strong>{{ formatPeso(tx.changeAmount) }}</strong>
                                                    </span>
                                                </template>
                                                <span class="text-[13px] font-semibold text-[#5AACDB]">
                                                    Total: {{ formatPeso(tx.total) }}
                                                </span>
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
                    <ReceiptText class="h-8 w-8 text-[#5AACDB]" />
                    <p class="mt-2.5 text-[14px] font-medium text-[#333333]">
                        {{ transactions.length === 0 ? 'No transactions recorded yet' : 'No matching transactions found' }}
                    </p>
                    <p class="mt-1 text-[12px] text-[#717173]">
                        {{
                            transactions.length === 0
                                ? 'Complete a sale in the POS terminal to see transactions logged here.'
                                : 'Try adjusting your search or filter criteria.'
                        }}
                    </p>
                    <Link
                        v-if="transactions.length === 0"
                        :href="route('pos')"
                        class="mt-4 inline-flex h-[38px] items-center gap-1.5 rounded-[6px] bg-[#5AACDB] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#4B9DCA]"
                    >
                        <ShoppingCart class="h-4 w-4" />
                        <span>Go to POS</span>
                    </Link>
                </div>

                <div class="mt-5 flex flex-col items-center justify-between gap-3 border-t border-[#EEEEEE] pt-4 sm:flex-row">
                    <p class="text-[12px] text-[#717173]">
                        Showing
                        <span class="font-medium text-[#333333]">{{ rangeStart }}</span>
                        &ndash;
                        <span class="font-medium text-[#333333]">{{ rangeEnd }}</span>
                        of
                        <span class="font-medium text-[#333333]">{{ filteredTransactions.length }}</span>
                        {{ filteredTransactions.length === 1 ? 'transaction' : 'transactions' }}
                    </p>

                    <nav aria-label="Transactions pagination" class="flex items-center gap-1.5">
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

        <PosReceiptModal
            v-if="selectedReceipt"
            :receipt="selectedReceipt"
            title="Transaction Receipt"
            close-label="Close"
            @close="selectedReceipt = null"
        />
    </div>
</template>
