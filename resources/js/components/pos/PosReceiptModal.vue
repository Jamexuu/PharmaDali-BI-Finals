<script setup lang="ts">
import { formatPeso } from '@/composables/usePosCart';
import type { CompletedSale } from '@/types/pos';
import { CheckCircle2, Printer, X } from 'lucide-vue-next';

withDefaults(
    defineProps<{
        receipt: CompletedSale;
        title?: string;
        closeLabel?: string;
    }>(),
    {
        title: 'Sale Completed',
        closeLabel: 'New Transaction',
    },
);

const emit = defineEmits<{
    close: [];
}>();

const handlePrint = () => {
    window.print();
};
</script>

<template>
    <div
        role="dialog"
        aria-modal="true"
        aria-labelledby="pos-receipt-title"
        class="fixed inset-0 z-50 flex items-center justify-center bg-[#333333]/50 p-4 backdrop-blur-[1px]"
    >
        <div class="w-full max-w-[440px] rounded-[10px] border border-[#D9D9D9] bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2 text-emerald-600">
                    <CheckCircle2 class="h-5 w-5" />
                    <h2 id="pos-receipt-title" class="text-[16px] font-semibold text-[#333333]">{{ title }}</h2>
                </div>
                <button
                    type="button"
                    aria-label="Close receipt"
                    class="text-[#717173] transition-colors hover:text-[#333333]"
                    @click="emit('close')"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <div class="mt-4 flex flex-col items-center border-b border-dashed border-[#D9D9D9] pb-4 text-center">
                <img src="/images/pharmadali-logo.svg" alt="PharmaDali" class="h-8 w-auto" />
                <p class="mt-1 text-[11px] text-[#717173]">
                    Mas pina<span class="text-[#F33E3E]">dali</span>ng pagbili ng gamot!
                </p>
                <p class="mt-2 text-[12px] font-semibold text-[#333333]">{{ receipt.referenceNo }}</p>
                <p class="text-[11px] text-[#717173]">{{ receipt.completedAt }}</p>
            </div>

            <div class="mt-3 space-y-1 border-b border-dashed border-[#D9D9D9] pb-3 text-[12px] text-[#444444]">
                <div class="flex justify-between">
                    <span class="text-[#717173]">Cashier</span>
                    <span class="font-medium">{{ receipt.cashierName }} ({{ receipt.cashierAdminId }})</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#717173]">Customer Type</span>
                    <span class="font-medium">{{ receipt.discountType === 'senior_pwd' ? 'Senior / PWD' : 'Regular' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#717173]">Payment</span>
                    <span class="font-medium uppercase">{{ receipt.paymentMethod }}</span>
                </div>
            </div>

            <div class="mt-3 max-h-[180px] space-y-2 overflow-y-auto border-b border-dashed border-[#D9D9D9] pb-3 text-[12px]">
                <div v-for="item in receipt.items" :key="item.itemId ?? item.id" class="flex items-start justify-between gap-2">
                    <div>
                        <p class="font-medium text-[#333333]">{{ item.name }} ({{ item.dosage }})</p>
                        <p class="text-[11px] text-[#717173]">
                            {{ item.quantity }} &times; {{ formatPeso(item.price) }}
                        </p>
                    </div>
                    <span class="font-medium text-[#333333]">{{ formatPeso(item.lineTotal) }}</span>
                </div>
            </div>

            <div class="mt-3 space-y-1 text-[12px] text-[#444444]">
                <div class="flex justify-between">
                    <span>Subtotal</span>
                    <span>{{ formatPeso(receipt.subtotal) }}</span>
                </div>
                <div v-if="receipt.discountAmount > 0" class="flex justify-between text-[#F33E3E]">
                    <span>Senior / PWD Discount</span>
                    <span>-{{ formatPeso(receipt.discountAmount) }}</span>
                </div>
                <div class="flex justify-between text-[#717173]">
                    <span>{{ receipt.discountType === 'senior_pwd' ? 'VAT (Exempt)' : 'VAT (12% Incl.)' }}</span>
                    <span>{{ formatPeso(receipt.vatAmount) }}</span>
                </div>
                <div class="flex justify-between pt-1.5 text-[15px] font-semibold text-[#333333]">
                    <span>Total Paid</span>
                    <span class="text-[#5AACDB]">{{ formatPeso(receipt.total) }}</span>
                </div>
                <template v-if="receipt.paymentMethod === 'cash'">
                    <div class="flex justify-between text-[#717173]">
                        <span>Cash Tendered</span>
                        <span>{{ formatPeso(receipt.cashTendered) }}</span>
                    </div>
                    <div class="flex justify-between font-medium text-emerald-700">
                        <span>Change</span>
                        <span>{{ formatPeso(receipt.changeAmount) }}</span>
                    </div>
                </template>
            </div>

            <div class="mt-5 flex items-center gap-2.5">
                <button
                    type="button"
                    class="inline-flex h-[38px] flex-1 items-center justify-center gap-1.5 rounded-[6px] border border-[#D9D9D9] bg-white px-4 text-[13px] font-medium text-[#444444] transition-colors hover:border-[#5AACDB] hover:text-[#5AACDB]"
                    @click="handlePrint"
                >
                    <Printer class="h-4 w-4" />
                    <span>Print Receipt</span>
                </button>
                <button
                    type="button"
                    class="inline-flex h-[38px] flex-1 items-center justify-center rounded-[6px] bg-[#5AACDB] px-4 text-[13px] font-medium text-white transition-colors hover:bg-[#4B9DCA] active:bg-[#428EB9]"
                    @click="emit('close')"
                >
                    {{ closeLabel }}
                </button>
            </div>
        </div>
    </div>
</template>
