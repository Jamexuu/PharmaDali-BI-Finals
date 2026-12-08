import { INITIAL_POS_CATALOG } from '@/data/posCatalog';
import type { CartItem, CompletedSale, CustomerDiscountType, MedicineCategory, MedicineProduct, PaymentMethod } from '@/types/pos';
import { computed, ref, watch } from 'vue';

const VAT_RATE = 0.12;
const SENIOR_PWD_DISCOUNT_RATE = 0.2;
const ITEMS_PER_PAGE = 6;

const roundCurrency = (amount: number): number => Math.round((amount + Number.EPSILON) * 100) / 100;

export function formatPeso(amount: number): string {
    return `₱${amount.toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })}`;
}

export function usePosCart(initialCatalog?: MedicineProduct[]) {
    const products = ref<MedicineProduct[]>((initialCatalog && initialCatalog.length > 0 ? initialCatalog : INITIAL_POS_CATALOG).map((item) => ({ ...item })));
    const searchQuery = ref('');
    const selectedCategory = ref<'All' | MedicineCategory>('All');
    const currentPage = ref(1);
    const pageSize = ITEMS_PER_PAGE;
    const cart = ref<CartItem[]>([]);
    const discountType = ref<CustomerDiscountType>('regular');
    const paymentMethod = ref<PaymentMethod>('cash');
    const cashTenderedInput = ref('');
    const transactionSequence = ref(1);
    const completedSales = ref<CompletedSale[]>([]);
    const activeReceipt = ref<CompletedSale | null>(null);

    const referenceNo = computed(() => {
        const now = new Date();
        const yyyy = now.getFullYear();
        const mm = String(now.getMonth() + 1).padStart(2, '0');
        const dd = String(now.getDate()).padStart(2, '0');
        const seq = String(transactionSequence.value).padStart(3, '0');
        return `PD-${yyyy}${mm}${dd}-${seq}`;
    });

    const filteredProducts = computed(() => {
        const query = searchQuery.value.trim().toLowerCase();

        return products.value.filter((product) => {
            const matchesCategory = selectedCategory.value === 'All' || product.category === selectedCategory.value;
            if (!matchesCategory) {
                return false;
            }

            if (!query) {
                return true;
            }

            return (
                product.name.toLowerCase().includes(query) ||
                product.genericName.toLowerCase().includes(query) ||
                product.sku.toLowerCase().includes(query) ||
                product.category.toLowerCase().includes(query)
            );
        });
    });

    const totalPages = computed(() => Math.max(1, Math.ceil(filteredProducts.value.length / pageSize)));

    const paginatedProducts = computed(() => {
        const start = (currentPage.value - 1) * pageSize;
        return filteredProducts.value.slice(start, start + pageSize);
    });

    const setPage = (page: number) => {
        currentPage.value = Math.min(Math.max(1, page), totalPages.value);
    };

    watch([searchQuery, selectedCategory], () => {
        currentPage.value = 1;
    });

    watch(totalPages, (nextTotalPages) => {
        if (currentPage.value > nextTotalPages) {
            currentPage.value = nextTotalPages;
        }
    });

    const cartQuantityByProductId = computed<Record<number, number>>(() => {
        const map: Record<number, number> = {};
        for (const item of cart.value) {
            map[item.product.id] = item.quantity;
        }
        return map;
    });

    const totalItemsCount = computed(() => cart.value.reduce((sum, item) => sum + item.quantity, 0));

    const subtotal = computed(() =>
        roundCurrency(cart.value.reduce((sum, item) => sum + item.product.price * item.quantity, 0)),
    );

    const vatableSales = computed(() => {
        if (discountType.value === 'senior_pwd') {
            return 0;
        }

        return roundCurrency(subtotal.value / (1 + VAT_RATE));
    });

    const vatAmount = computed(() => {
        if (discountType.value === 'senior_pwd') {
            return 0;
        }

        return roundCurrency(subtotal.value - vatableSales.value);
    });

    const discountAmount = computed(() => {
        if (discountType.value !== 'senior_pwd') {
            return 0;
        }

        const vatExemptBase = roundCurrency(subtotal.value / (1 + VAT_RATE));
        return roundCurrency(vatExemptBase * SENIOR_PWD_DISCOUNT_RATE);
    });

    const totalAmount = computed(() => {
        if (discountType.value === 'senior_pwd') {
            const vatExemptBase = roundCurrency(subtotal.value / (1 + VAT_RATE));
            return roundCurrency(Math.max(0, vatExemptBase - discountAmount.value));
        }

        return subtotal.value;
    });

    const parsedCashTendered = computed(() => {
        const numeric = Number.parseFloat(cashTenderedInput.value);
        return Number.isFinite(numeric) && numeric >= 0 ? roundCurrency(numeric) : 0;
    });

    const changeAmount = computed(() => {
        if (paymentMethod.value !== 'cash') {
            return 0;
        }

        return roundCurrency(Math.max(0, parsedCashTendered.value - totalAmount.value));
    });

    const isCashInsufficient = computed(() => {
        if (paymentMethod.value !== 'cash' || cart.value.length === 0) {
            return false;
        }

        return cashTenderedInput.value.trim().length > 0 && parsedCashTendered.value < totalAmount.value;
    });

    const canCheckout = computed(() => {
        if (cart.value.length === 0) {
            return false;
        }

        if (paymentMethod.value === 'cash') {
            return parsedCashTendered.value >= totalAmount.value && totalAmount.value > 0;
        }

        return totalAmount.value > 0;
    });

    const lowStockCount = computed(() => products.value.filter((product) => product.stock <= 15).length);

    const sessionRevenue = computed(() =>
        roundCurrency(completedSales.value.reduce((sum, sale) => sum + sale.total, 0)),
    );

    const addToCart = (productId: number) => {
        const product = products.value.find((item) => item.id === productId);
        if (!product || product.stock <= 0) {
            return;
        }

        const existing = cart.value.find((item) => item.product.id === productId);
        if (existing) {
            if (existing.quantity < product.stock) {
                existing.quantity += 1;
            }
            return;
        }

        cart.value.push({
            product,
            quantity: 1,
        });
    };

    const updateQuantity = (productId: number, delta: number) => {
        const index = cart.value.findIndex((item) => item.product.id === productId);
        if (index === -1) {
            return;
        }

        const item = cart.value[index];
        const nextQty = item.quantity + delta;

        if (nextQty <= 0) {
            cart.value.splice(index, 1);
            return;
        }

        if (nextQty <= item.product.stock) {
            item.quantity = nextQty;
        }
    };

    const removeFromCart = (productId: number) => {
        cart.value = cart.value.filter((item) => item.product.id !== productId);
    };

    const clearCart = () => {
        cart.value = [];
        discountType.value = 'regular';
        cashTenderedInput.value = '';
    };

    const applyQuickCash = (amount: number | 'exact') => {
        if (amount === 'exact') {
            cashTenderedInput.value = totalAmount.value.toFixed(2);
            return;
        }

        cashTenderedInput.value = amount.toFixed(2);
    };

    const completeSale = (cashier: { name: string; adminId: string }): CompletedSale | null => {
        if (!canCheckout.value) {
            return null;
        }

        const paidAmount = paymentMethod.value === 'cash' ? parsedCashTendered.value : totalAmount.value;
        const sale: CompletedSale = {
            referenceNo: referenceNo.value,
            completedAt: new Date().toLocaleString('en-PH', {
                year: 'numeric',
                month: 'short',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
            }),
            cashierName: cashier.name,
            cashierAdminId: cashier.adminId,
            discountType: discountType.value,
            paymentMethod: paymentMethod.value,
            items: cart.value.map((item) => ({
                id: item.product.id,
                sku: item.product.sku,
                name: item.product.name,
                dosage: item.product.dosage,
                unit: item.product.unit,
                price: item.product.price,
                quantity: item.quantity,
                lineTotal: roundCurrency(item.product.price * item.quantity),
            })),
            subtotal: subtotal.value,
            vatableSales: vatableSales.value,
            vatAmount: vatAmount.value,
            discountAmount: discountAmount.value,
            total: totalAmount.value,
            cashTendered: paidAmount,
            changeAmount: paymentMethod.value === 'cash' ? changeAmount.value : 0,
        };

        for (const item of cart.value) {
            const product = products.value.find((p) => p.id === item.product.id);
            if (product) {
                product.stock = Math.max(0, product.stock - item.quantity);
            }
        }

        completedSales.value.unshift(sale);
        activeReceipt.value = sale;
        transactionSequence.value += 1;
        clearCart();

        return sale;
    };

    const syncProducts = (nextProducts: MedicineProduct[]) => {
        if (!nextProducts || nextProducts.length === 0) {
            return;
        }

        products.value = nextProducts.map((item) => ({ ...item }));

        for (const cartItem of cart.value) {
            const latest = products.value.find((product) => product.id === cartItem.product.id);
            if (latest) {
                cartItem.product = latest;
                if (cartItem.quantity > latest.stock) {
                    cartItem.quantity = latest.stock;
                }
            }
        }

        cart.value = cart.value.filter((cartItem) => cartItem.quantity > 0);
    };

    const recordServerSale = (sale: CompletedSale): CompletedSale => {
        completedSales.value.unshift(sale);
        activeReceipt.value = sale;
        transactionSequence.value += 1;
        clearCart();

        return sale;
    };

    const closeReceipt = () => {
        activeReceipt.value = null;
    };

    return {
        products,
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
        vatableSales,
        vatAmount,
        discountAmount,
        totalAmount,
        parsedCashTendered,
        changeAmount,
        isCashInsufficient,
        canCheckout,
        lowStockCount,
        completedSales,
        sessionRevenue,
        activeReceipt,
        addToCart,
        updateQuantity,
        removeFromCart,
        clearCart,
        applyQuickCash,
        completeSale,
        recordServerSale,
        closeReceipt,
    };
}
