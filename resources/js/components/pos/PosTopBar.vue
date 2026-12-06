<script setup lang="ts">
import LogoutConfirmModal from '@/components/auth/LogoutConfirmModal.vue';
import type { User } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Boxes, LogOut, ReceiptText, ShieldCheck, ShoppingCart } from 'lucide-vue-next';
import { computed, ref } from 'vue';

defineProps<{
    user: User;
}>();

const page = usePage();
const showLogoutModal = ref(false);
const isLoggingOut = ref(false);

const currentPath = computed(() => page.url.split('?')[0]);

const navItems = [
    { label: 'POS', href: route('pos'), match: '/pos', icon: ShoppingCart },
    { label: 'Inventory', href: route('inventory.index'), match: '/inventory', icon: Boxes },
    { label: 'Transactions', href: route('transactions.index'), match: '/transactions', icon: ReceiptText },
];

const handleRequestLogout = () => {
    showLogoutModal.value = true;
};

const handleCancelLogout = () => {
    if (!isLoggingOut.value) {
        showLogoutModal.value = false;
    }
};

const handleConfirmLogout = () => {
    isLoggingOut.value = true;
    router.post(
        route('logout'),
        {},
        {
            onFinish: () => {
                isLoggingOut.value = false;
                showLogoutModal.value = false;
            },
        },
    );
};
</script>

<template>
    <header class="sticky top-0 z-30 border-b border-[#D9D9D9] bg-white">
        <div class="mx-auto flex max-w-[1440px] items-center justify-between gap-4 px-4 py-3 sm:px-6">
            <div class="flex items-center gap-6">
                <Link :href="route('pos')" class="flex shrink-0 items-center">
                    <img src="/images/pharmadali-logo.svg" alt="PharmaDali" class="h-9 w-auto select-none sm:h-10" />
                </Link>

                <nav aria-label="Main navigation" class="flex items-center gap-1.5">
                    <Link
                        v-for="item in navItems"
                        :key="item.match"
                        :href="item.href"
                        :class="[
                            'inline-flex h-[36px] items-center gap-1.5 rounded-[6px] px-3.5 text-[13px] font-medium transition-colors',
                            currentPath.startsWith(item.match)
                                ? 'bg-[#5AACDB] text-white'
                                : 'text-[#444444] hover:bg-[#F1F4FF] hover:text-[#5AACDB]',
                        ]"
                    >
                        <component :is="item.icon" class="h-4 w-4" :stroke-width="2" />
                        <span>{{ item.label }}</span>
                    </Link>
                </nav>
            </div>

            <div class="flex items-center gap-3">
                <div class="flex items-center gap-2.5 rounded-[8px] border border-[#D9D9D9] bg-[#F1F4FF]/70 px-3 py-1.5">
                    <div class="flex h-8 w-8 items-center justify-center rounded-full bg-[#5AACDB] text-white">
                        <ShieldCheck class="h-4 w-4" :stroke-width="2" />
                    </div>
                    <div class="hidden leading-tight sm:block">
                        <p class="text-[13px] font-medium text-[#333333]">{{ user.name }}</p>
                        <p class="text-[11px] font-medium tracking-wide text-[#5AACDB]">{{ user.admin_id }}</p>
                    </div>
                    <span class="text-[11px] font-semibold text-[#5AACDB] sm:hidden">{{ user.admin_id }}</span>
                </div>

                <button
                    type="button"
                    :disabled="isLoggingOut"
                    class="inline-flex h-[38px] items-center gap-1.5 rounded-[6px] border border-[#F33E3E]/30 bg-[#FFF5F5] px-3.5 text-[13px] font-medium text-[#D92D20] transition-colors hover:border-[#F33E3E] hover:bg-[#F33E3E] hover:text-white disabled:cursor-not-allowed disabled:opacity-60"
                    @click="handleRequestLogout"
                >
                    <LogOut class="h-4 w-4" :stroke-width="2" />
                    <span class="hidden sm:inline">{{ isLoggingOut ? 'Logging out...' : 'Log Out' }}</span>
                </button>
            </div>
        </div>

        <LogoutConfirmModal
            v-if="showLogoutModal"
            :user-name="user.name"
            :admin-id="user.admin_id"
            :processing="isLoggingOut"
            @confirm="handleConfirmLogout"
            @cancel="handleCancelLogout"
        />
    </header>
</template>
