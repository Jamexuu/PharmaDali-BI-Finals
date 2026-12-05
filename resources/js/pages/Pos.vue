<script setup lang="ts">
import FormAlert from '@/components/auth/FormAlert.vue';
import SuccessModal from '@/components/common/SuccessModal.vue';
import PosCatalogPanel from '@/components/pos/PosCatalogPanel.vue';
import PosOrderPanel from '@/components/pos/PosOrderPanel.vue';
import PosReceiptModal from '@/components/pos/PosReceiptModal.vue';
import PosTopBar from '@/components/pos/PosTopBar.vue';
import { formatPeso, usePosCart } from '@/composables/usePosCart';
import type { SharedData } from '@/types';
import type { CompletedSale, MedicineProduct } from '@/types/pos';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    medicines?: MedicineProduct[];
}>();

const page = usePage<SharedData>();
const currentUser = computed(() => page.props.auth.user!);

const isCheckingOut = ref(false);
const checkoutError = ref('');
const completedSaleModal = ref<CompletedSale | null>(null);
const showReceiptModal = ref(false);

const {
    syncProducts,
    filteredProducts,
    paginatedProducts,
    currentPage,
    pageSize,
    totalPages,
    setPage,
    searchQuery,
    selectedCategory,
    cart,
    cartQuantityByProductId,
    discountType,
    paymentMethod,
    cashTenderedInput,
    referenceNo,
    totalItemsCount,
    subtotal,
    vatAmount,
    discountAmount,
    totalAmount,
    changeAmount,
    isCashInsufficient,
    canCheckout,
    activeReceipt,
    addToCart,
    updateQuantity,
    removeFromCart,
    clearCart,
    applyQuickCash,
    completeSale,
    closeReceipt,
} = usePosCart(props.medicines);

watch(
    () => props.medicines,
    (nextMedicines) => {
        if (nextMedicines) {
            syncProducts(nextMedicines);
        }
    },
);

const successMessage = computed(() => {
    const sale = completedSaleModal.value;
    if (!sale) {
        return '';
    }

    const base = `Sale ${sale.referenceNo} (${formatPeso(sale.total)}) has been completed.`;
    if (sale.paymentMethod === 'cash') {
        return `${base} Change due: ${formatPeso(sale.changeAmount)}.`;
    }

    return base;
});

const handleCompleteSale = () => {
    if (!canCheckout.value || isCheckingOut.value) {
        return;
    }

    checkoutError.value = '';
    const itemsPayload = cart.value.map((item) => ({
        id: item.product.id,
        quantity: item.quantity,
    }));

    const finalizeClientSale = () => {
        const sale = completeSale({
            name: currentUser.value.name,
            adminId: currentUser.value.admin_id,
        });

        if (sale) {
            completedSaleModal.value = sale;
            showReceiptModal.value = false;
        }
    };

    if (props.medicines && props.medicines.length > 0) {
        isCheckingOut.value = true;
        router.post(
            route('pos.checkout'),
            { items: itemsPayload },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    finalizeClientSale();
                },
                onError: (errors) => {
                    checkoutError.value = errors.items || 'Unable to complete checkout. Please check stock availability.';
                },
                onFinish: () => {
                    isCheckingOut.value = false;
                },
            },
        );
        return;
    }

    finalizeClientSale();
};

const handleCloseSuccessModal = () => {
    completedSaleModal.value = null;
    closeReceipt();
};

const handleOpenReceiptFromSuccess = () => {
    completedSaleModal.value = null;
    showReceiptModal.value = true;
};

const handleCloseReceipt = () => {
    showReceiptModal.value = false;
    closeReceipt();
};
</script>

<template>
    <Head title="POS" />

    <div class="min-h-screen bg-[#F1F4FF] font-poppins text-[#333333]">
        <PosTopBar :user="currentUser" />

        <main class="mx-auto max-w-[1440px] px-4 py-6 sm:px-6">
            <FormAlert v-if="checkoutError" variant="error" :message="checkoutError" />

            <div class="grid grid-cols-1 items-stretch gap-6 lg:grid-cols-12">
                <div class="flex flex-col lg:col-span-8">
                    <PosCatalogPanel
                        :products="paginatedProducts"
                        :total-filtered-count="filteredProducts.length"
                        :current-page="currentPage"
                        :page-size="pageSize"
                        :total-pages="totalPages"
                        :search-query="searchQuery"
                        :selected-category="selectedCategory"
                        :cart-quantity-by-product-id="cartQuantityByProductId"
                        @update:search-query="searchQuery = $event"
                        @update:selected-category="selectedCategory = $event"
                        @update:page="setPage"
                        @add-to-cart="addToCart"
                    />
                </div>

                <div class="flex flex-col lg:col-span-4">
                    <PosOrderPanel
                        :reference-no="referenceNo"
                        :cart="cart"
                        :total-items-count="totalItemsCount"
                        :discount-type="discountType"
                        :payment-method="paymentMethod"
                        :cash-tendered-input="cashTenderedInput"
                        :subtotal="subtotal"
                        :vat-amount="vatAmount"
                        :discount-amount="discountAmount"
                        :total-amount="totalAmount"
                        :change-amount="changeAmount"
                        :is-cash-insufficient="isCashInsufficient"
                        :can-checkout="canCheckout && !isCheckingOut"
                        @update:discount-type="discountType = $event"
                        @update:payment-method="paymentMethod = $event"
                        @update:cash-tendered-input="cashTenderedInput = $event"
                        @update-quantity="updateQuantity"
                        @remove-from-cart="removeFromCart"
                        @clear-cart="clearCart"
                        @apply-quick-cash="applyQuickCash"
                        @complete-sale="handleCompleteSale"
                    />
                </div>
            </div>
        </main>

        <SuccessModal
            v-if="completedSaleModal"
            title="Transaction Successful"
            :message="successMessage"
            primary-label="Done"
            secondary-label="View Receipt"
            @close="handleCloseSuccessModal"
            @secondary="handleOpenReceiptFromSuccess"
        />

        <PosReceiptModal v-if="showReceiptModal && activeReceipt" :receipt="activeReceipt" @close="handleCloseReceipt" />
    </div>
</template>
