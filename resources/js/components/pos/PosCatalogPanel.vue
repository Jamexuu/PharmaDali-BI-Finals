<script setup lang="ts">
import { formatPeso } from '@/composables/usePosCart';
import { POS_CATEGORIES } from '@/data/posCatalog';
import type { MedicineCategory, MedicineProduct } from '@/types/pos';
import { ChevronLeft, ChevronRight, Pill, Plus, Search, X } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    products: MedicineProduct[];
    totalFilteredCount: number;
    currentPage: number;
    pageSize: number;
    totalPages: number;
    searchQuery: string;
    selectedCategory: 'All' | MedicineCategory;
    cartQuantityByProductId: Record<number, number>;
}>();

const emit = defineEmits<{
    'update:searchQuery': [value: string];
    'update:selectedCategory': [value: 'All' | MedicineCategory];
    'update:page': [page: number];
    addToCart: [productId: number];
}>();

const onSearchInput = (event: Event) => {
    const target = event.target as HTMLInputElement;
    emit('update:searchQuery', target.value);
};

const pageNumbers = computed(() => Array.from({ length: props.totalPages }, (_, index) => index + 1));

const rangeStart = computed(() => {
    if (props.totalFilteredCount === 0) {
        return 0;
    }

    return (props.currentPage - 1) * props.pageSize + 1;
});

const rangeEnd = computed(() => Math.min(props.currentPage * props.pageSize, props.totalFilteredCount));
</script>

<template>
    <section class="flex h-full flex-col rounded-[10px] border border-[#D9D9D9] bg-white p-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-[22px] font-semibold leading-tight text-[#5AACDB]">Point of Sale</h1>
                <p class="mt-0.5 text-[12px] text-[#717173]">Select medicines to add to the current customer order.</p>
            </div>

            <div class="relative w-full sm:max-w-[320px]">
                <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#717173]" />
                <input
                    type="text"
                    :value="searchQuery"
                    placeholder="Search medicine, generic, or SKU..."
                    aria-label="Search medicine, generic name, or SKU"
                    class="h-[42px] w-full rounded-[8px] border-0 bg-[#EEEEEE] pl-10 pr-9 text-[13px] text-[#444444] transition-all placeholder:text-[#B5B5B5] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                    @input="onSearchInput"
                />
                <button
                    v-if="searchQuery"
                    type="button"
                    aria-label="Clear search"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-[#717173] hover:text-[#444444]"
                    @click="emit('update:searchQuery', '')"
                >
                    <X class="h-4 w-4" />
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
                @click="emit('update:selectedCategory', category)"
            >
                {{ category }}
            </button>
        </div>

        <div v-if="products.length > 0" class="mt-5 grid flex-1 content-start grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-3">
            <article
                v-for="product in products"
                :key="product.id"
                :class="[
                    'group flex flex-col justify-between rounded-[10px] border p-4 transition-all',
                    product.stock === 0
                        ? 'border-[#D9D9D9] bg-[#F7F8FC] opacity-65'
                        : cartQuantityByProductId[product.id]
                          ? 'border-[#5AACDB] bg-[#F8FCFF] ring-1 ring-[#5AACDB]/30'
                          : 'border-[#D9D9D9] bg-white hover:border-[#5AACDB]',
                ]"
            >
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[11px] font-medium tracking-wide text-[#717173]">{{ product.sku }}</span>
                        <div class="flex items-center gap-1.5">
                            <span
                                v-if="cartQuantityByProductId[product.id]"
                                class="rounded-full bg-[#5AACDB] px-2 py-0.5 text-[10px] font-semibold text-white"
                            >
                                {{ cartQuantityByProductId[product.id] }} in cart
                            </span>
                            <span
                                :class="[
                                    'rounded-[5px] border px-2 py-0.5 text-[10px] font-semibold',
                                    product.requiresPrescription
                                        ? 'border-[#F33E3E]/30 bg-[#FFF5F5] text-[#F33E3E]'
                                        : 'border-[#5AACDB]/30 bg-[#EAF6FC] text-[#5AACDB]',
                                ]"
                            >
                                {{ product.requiresPrescription ? 'Rx' : 'OTC' }}
                            </span>
                        </div>
                    </div>

                    <h2 class="mt-2 text-[15px] font-semibold text-[#333333]">{{ product.name }}</h2>
                    <p class="mt-0.5 line-clamp-1 text-[12px] text-[#717173]">{{ product.genericName }}</p>
                    <p class="mt-1 text-[11px] font-medium text-[#444444]">{{ product.dosage }} &middot; {{ product.category }}</p>
                </div>

                <div class="mt-4 flex items-end justify-between gap-2 border-t border-[#EEEEEE] pt-3">
                    <div>
                        <p class="text-[16px] font-semibold leading-none text-[#5AACDB]">
                            {{ formatPeso(product.price) }}
                            <span class="text-[11px] font-normal text-[#717173]">/ {{ product.unit }}</span>
                        </p>
                        <p
                            :class="[
                                'mt-1 text-[11px] font-medium',
                                product.stock === 0
                                    ? 'text-[#F33E3E]'
                                    : product.stock <= 15
                                      ? 'text-[#D92D20]'
                                      : 'text-[#717173]',
                            ]"
                        >
                            {{ product.stock === 0 ? 'Out of stock' : `${product.stock} left in stock` }}
                        </p>
                    </div>

                    <button
                        type="button"
                        :disabled="product.stock === 0 || (cartQuantityByProductId[product.id] ?? 0) >= product.stock"
                        class="inline-flex h-[34px] items-center gap-1 rounded-[6px] bg-[#5AACDB] px-3 text-[12px] font-medium text-white transition-colors hover:bg-[#4B9DCA] active:bg-[#428EB9] disabled:cursor-not-allowed disabled:opacity-50"
                        @click="emit('addToCart', product.id)"
                    >
                        <Plus class="h-3.5 w-3.5" :stroke-width="2.2" />
                        <span>Add</span>
                    </button>
                </div>
            </article>
        </div>

        <div
            v-else
            class="mt-5 flex flex-1 flex-col items-center justify-center rounded-[10px] border border-dashed border-[#D9D9D9] bg-[#F1F4FF]/40 px-4 py-12 text-center"
        >
            <Pill class="h-8 w-8 text-[#5AACDB]" />
            <p class="mt-2.5 text-[14px] font-medium text-[#333333]">No medicines matched your search</p>
            <p class="mt-1 text-[12px] text-[#717173]">Try a different brand name, generic name, SKU, or category.</p>
        </div>

        <div class="mt-auto flex flex-col items-center justify-between gap-3 border-t border-[#EEEEEE] pt-4 sm:flex-row">
            <p class="text-[12px] text-[#717173]">
                Showing
                <span class="font-medium text-[#333333]">{{ rangeStart }}</span>
                &ndash;
                <span class="font-medium text-[#333333]">{{ rangeEnd }}</span>
                of
                <span class="font-medium text-[#333333]">{{ totalFilteredCount }}</span>
                medicines
            </p>

            <nav aria-label="Medicine catalog pagination" class="flex items-center gap-1.5">
                <button
                    type="button"
                    :disabled="currentPage <= 1"
                    aria-label="Previous page"
                    class="inline-flex h-[32px] items-center gap-1 rounded-[6px] border border-[#D9D9D9] bg-white px-2.5 text-[12px] font-medium text-[#444444] transition-colors hover:border-[#5AACDB] hover:text-[#5AACDB] disabled:cursor-not-allowed disabled:opacity-45"
                    @click="emit('update:page', currentPage - 1)"
                >
                    <ChevronLeft class="h-3.5 w-3.5" />
                    <span>Prev</span>
                </button>

                <button
                    v-for="page in pageNumbers"
                    :key="page"
                    type="button"
                    :aria-current="page === currentPage ? 'page' : undefined"
                    :class="[
                        'inline-flex h-[32px] min-w-[32px] items-center justify-center rounded-[6px] border px-2 text-[12px] font-medium transition-colors',
                        page === currentPage
                            ? 'border-[#5AACDB] bg-[#5AACDB] text-white'
                            : 'border-[#D9D9D9] bg-white text-[#444444] hover:border-[#5AACDB] hover:text-[#5AACDB]',
                    ]"
                    @click="emit('update:page', page)"
                >
                    {{ page }}
                </button>

                <button
                    type="button"
                    :disabled="currentPage >= totalPages"
                    aria-label="Next page"
                    class="inline-flex h-[32px] items-center gap-1 rounded-[6px] border border-[#D9D9D9] bg-white px-2.5 text-[12px] font-medium text-[#444444] transition-colors hover:border-[#5AACDB] hover:text-[#5AACDB] disabled:cursor-not-allowed disabled:opacity-45"
                    @click="emit('update:page', currentPage + 1)"
                >
                    <span>Next</span>
                    <ChevronRight class="h-3.5 w-3.5" />
                </button>
            </nav>
        </div>
    </section>
</template>
