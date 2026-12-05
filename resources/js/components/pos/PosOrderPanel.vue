<script setup lang="ts">
import FormAlert from '@/components/auth/FormAlert.vue';
import { formatPeso } from '@/composables/usePosCart';
import type { CartItem, CustomerDiscountType, PaymentMethod } from '@/types/pos';
import { Banknote, CreditCard, Minus, Plus, ShoppingBag, Smartphone, Trash2 } from 'lucide-vue-next';

defineProps<{
    referenceNo: string;
    cart: CartItem[];
    totalItemsCount: number;
    discountType: CustomerDiscountType;
    paymentMethod: PaymentMethod;
    cashTenderedInput: string;
    subtotal: number;
    vatAmount: number;
    discountAmount: number;
    totalAmount: number;
    changeAmount: number;
    isCashInsufficient: boolean;
    canCheckout: boolean;
}>();

const emit = defineEmits<{
    'update:discountType': [value: CustomerDiscountType];
    'update:paymentMethod': [value: PaymentMethod];
    'update:cashTenderedInput': [value: string];
    updateQuantity: [productId: number, delta: number];
    removeFromCart: [productId: number];
    clearCart: [];
    applyQuickCash: [amount: number | 'exact'];
    completeSale: [];
}>();

const paymentOptions: Array<{ value: PaymentMethod; label: string }> = [
    { value: 'cash', label: 'Cash' },
    { value: 'gcash', label: 'GCash' },
    { value: 'card', label: 'Card' },
];

const quickCashAmounts: Array<number | 'exact'> = ['exact', 100, 500, 1000];

const onCashInput = (event: Event) => {
    const target = event.target as HTMLInputElement;
    emit('update:cashTenderedInput', target.value);
};
</script>

<template>
    <aside class="flex h-full flex-col rounded-[10px] border border-[#D9D9D9] bg-white p-5">
        <div class="flex items-start justify-between gap-3 border-b border-[#EEEEEE] pb-4">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-[20px] font-semibold leading-none text-[#5AACDB]">Current Order</h2>
                    <span
                        v-if="totalItemsCount > 0"
                        class="rounded-full bg-[#EAF6FC] px-2 py-0.5 text-[11px] font-semibold text-[#5AACDB]"
                    >
                        {{ totalItemsCount }} {{ totalItemsCount === 1 ? 'item' : 'items' }}
                    </span>
                </div>
                <p class="mt-1 text-[12px] text-[#717173]">Ref: {{ referenceNo }}</p>
            </div>

            <button
                v-if="cart.length > 0"
                type="button"
                class="text-[12px] font-medium text-[#F33E3E] transition-colors hover:text-[#D92D20]"
                @click="emit('clearCart')"
            >
                Clear
            </button>
        </div>

        <div v-if="cart.length > 0" class="my-4 max-h-[260px] flex-1 space-y-3 overflow-y-auto pr-1">
            <div
                v-for="item in cart"
                :key="item.product.id"
                class="flex items-center justify-between gap-3 rounded-[8px] border border-[#EEEEEE] bg-[#F9FAFE] p-3"
            >
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-1.5">
                        <p class="truncate text-[13px] font-semibold text-[#333333]">{{ item.product.name }}</p>
                        <span
                            v-if="item.product.requiresPrescription"
                            class="shrink-0 rounded bg-[#FFF5F5] px-1.5 py-0.5 text-[9px] font-semibold text-[#F33E3E]"
                        >
                            Rx
                        </span>
                    </div>
                    <p class="text-[11px] text-[#717173]">
                        {{ formatPeso(item.product.price) }} / {{ item.product.unit }} &middot; {{ item.product.dosage }}
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <div class="flex items-center rounded-[6px] border border-[#D9D9D9] bg-white">
                        <button
                            type="button"
                            :aria-label="`Decrease quantity for ${item.product.name}`"
                            class="flex h-7 w-7 items-center justify-center text-[#444444] hover:text-[#5AACDB]"
                            @click="emit('updateQuantity', item.product.id, -1)"
                        >
                            <Minus class="h-3.5 w-3.5" />
                        </button>
                        <span class="min-w-[26px] text-center text-[12px] font-semibold text-[#333333]">
                            {{ item.quantity }}
                        </span>
                        <button
                            type="button"
                            :disabled="item.quantity >= item.product.stock"
                            :aria-label="`Increase quantity for ${item.product.name}`"
                            class="flex h-7 w-7 items-center justify-center text-[#444444] hover:text-[#5AACDB] disabled:cursor-not-allowed disabled:opacity-40"
                            @click="emit('updateQuantity', item.product.id, 1)"
                        >
                            <Plus class="h-3.5 w-3.5" />
                        </button>
                    </div>

                    <div class="w-[70px] text-right">
                        <p class="text-[13px] font-semibold text-[#333333]">
                            {{ formatPeso(item.product.price * item.quantity) }}
                        </p>
                    </div>

                    <button
                        type="button"
                        :aria-label="`Remove ${item.product.name}`"
                        class="text-[#717173] transition-colors hover:text-[#F33E3E]"
                        @click="emit('removeFromCart', item.product.id)"
                    >
                        <Trash2 class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </div>

        <div
            v-else
            class="my-4 flex flex-1 flex-col items-center justify-center rounded-[8px] border border-dashed border-[#D9D9D9] bg-[#F1F4FF]/40 px-4 py-10 text-center"
        >
            <ShoppingBag class="h-8 w-8 text-[#5AACDB]" />
            <p class="mt-2.5 text-[13px] font-medium text-[#333333]">Order tray is empty</p>
            <p class="mt-1 text-[12px] text-[#717173]">Click "+ Add" on any medicine from the catalog to begin checkout.</p>
        </div>

        <div class="mt-auto space-y-4 border-t border-[#EEEEEE] pt-4">
            <div>
                <p class="mb-1.5 text-[12px] font-medium text-[#444444]">Customer Type</p>
                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        :class="[
                            'h-[36px] rounded-[6px] border text-[12px] font-medium transition-colors',
                            discountType === 'regular'
                                ? 'border-[#5AACDB] bg-[#EAF6FC] text-[#5AACDB]'
                                : 'border-[#D9D9D9] bg-white text-[#444444] hover:border-[#5AACDB]',
                        ]"
                        @click="emit('update:discountType', 'regular')"
                    >
                        Regular
                    </button>
                    <button
                        type="button"
                        :class="[
                            'h-[36px] rounded-[6px] border text-[12px] font-medium transition-colors',
                            discountType === 'senior_pwd'
                                ? 'border-[#5AACDB] bg-[#EAF6FC] text-[#5AACDB]'
                                : 'border-[#D9D9D9] bg-white text-[#444444] hover:border-[#5AACDB]',
                        ]"
                        @click="emit('update:discountType', 'senior_pwd')"
                    >
                        Senior / PWD (20%)
                    </button>
                </div>
            </div>

            <div>
                <p class="mb-1.5 text-[12px] font-medium text-[#444444]">Payment Method</p>
                <div class="grid grid-cols-3 gap-2">
                    <button
                        v-for="option in paymentOptions"
                        :key="option.value"
                        type="button"
                        :class="[
                            'inline-flex h-[36px] items-center justify-center gap-1.5 rounded-[6px] border text-[12px] font-medium transition-colors',
                            paymentMethod === option.value
                                ? 'border-[#5AACDB] bg-[#5AACDB] text-white'
                                : 'border-[#D9D9D9] bg-white text-[#444444] hover:border-[#5AACDB]',
                        ]"
                        @click="emit('update:paymentMethod', option.value)"
                    >
                        <Banknote v-if="option.value === 'cash'" class="h-3.5 w-3.5" />
                        <Smartphone v-else-if="option.value === 'gcash'" class="h-3.5 w-3.5" />
                        <CreditCard v-else class="h-3.5 w-3.5" />
                        <span>{{ option.label }}</span>
                    </button>
                </div>
            </div>

            <div class="space-y-1.5 rounded-[8px] bg-[#F1F4FF]/70 p-3.5 text-[13px]">
                <div class="flex items-center justify-between text-[#444444]">
                    <span>Subtotal</span>
                    <span>{{ formatPeso(subtotal) }}</span>
                </div>
                <div v-if="discountType === 'senior_pwd'" class="flex items-center justify-between text-[#F33E3E]">
                    <span>Senior / PWD Discount (20%)</span>
                    <span>-{{ formatPeso(discountAmount) }}</span>
                </div>
                <div class="flex items-center justify-between text-[12px] text-[#717173]">
                    <span>{{ discountType === 'senior_pwd' ? 'VAT (Exempt)' : 'VAT (12% Inclusive)' }}</span>
                    <span>{{ formatPeso(vatAmount) }}</span>
                </div>
                <div class="mt-2 flex items-center justify-between border-t border-[#D9D9D9] pt-2 text-[17px] font-semibold text-[#333333]">
                    <span>Total Due</span>
                    <span class="text-[#5AACDB]">{{ formatPeso(totalAmount) }}</span>
                </div>
            </div>

            <div v-if="paymentMethod === 'cash'" class="space-y-2.5">
                <div>
                    <label for="cash-tendered" class="mb-1.5 block text-[12px] font-medium text-[#444444]">Cash Tendered (₱)</label>
                    <input
                        id="cash-tendered"
                        type="number"
                        min="0"
                        step="0.01"
                        :value="cashTenderedInput"
                        placeholder="0.00"
                        class="h-[42px] w-full rounded-[8px] border-0 bg-[#EEEEEE] px-4 text-[14px] text-[#444444] transition-all placeholder:text-[#B5B5B5] focus:outline-none focus:ring-2 focus:ring-[#5AACDB]/40"
                        @input="onCashInput"
                    />
                </div>

                <div class="grid grid-cols-4 gap-1.5">
                    <button
                        v-for="amount in quickCashAmounts"
                        :key="String(amount)"
                        type="button"
                        :disabled="cart.length === 0"
                        class="h-[30px] rounded-[6px] border border-[#D9D9D9] bg-white text-[11px] font-medium text-[#444444] transition-colors hover:border-[#5AACDB] hover:text-[#5AACDB] disabled:cursor-not-allowed disabled:opacity-50"
                        @click="emit('applyQuickCash', amount)"
                    >
                        {{ amount === 'exact' ? 'Exact' : `₱${amount}` }}
                    </button>
                </div>

                <FormAlert
                    v-if="isCashInsufficient"
                    variant="error"
                    message="Cash tendered is less than the total amount due."
                    class="!mb-0"
                />

                <div
                    v-else-if="cart.length > 0 && cashTenderedInput"
                    class="flex items-center justify-between rounded-[8px] border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-[13px] font-medium text-emerald-700"
                >
                    <span>Change</span>
                    <span>{{ formatPeso(changeAmount) }}</span>
                </div>
            </div>

            <button
                type="button"
                :disabled="!canCheckout"
                class="inline-flex h-[42px] w-full items-center justify-center rounded-[6px] bg-[#5AACDB] px-5 text-[14px] font-medium text-white transition-colors hover:bg-[#4B9DCA] active:bg-[#428EB9] disabled:cursor-not-allowed disabled:opacity-50"
                @click="emit('completeSale')"
            >
                Complete Sale
            </button>
        </div>
    </aside>
</template>
