<script setup lang="ts" generic="T extends string | number">
import { Check, ChevronDown } from 'lucide-vue-next';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

export interface DropdownOption<V extends string | number = string> {
    value: V;
    label: string;
    description?: string;
    disabled?: boolean;
}

const props = withDefaults(
    defineProps<{
        modelValue: T;
        options: ReadonlyArray<DropdownOption<T>>;
        id?: string;
        ariaLabel?: string;
        placeholder?: string;
        disabled?: boolean;
        size?: 'sm' | 'md' | 'lg';
        variant?: 'filled' | 'outlined';
        hasError?: boolean;
        fullWidth?: boolean;
    }>(),
    {
        id: undefined,
        ariaLabel: undefined,
        placeholder: 'Select an option',
        disabled: false,
        size: 'md',
        variant: 'filled',
        hasError: false,
        fullWidth: false,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: T];
}>();

const isOpen = ref(false);
const highlightedIndex = ref(-1);
const triggerRef = ref<HTMLButtonElement | null>(null);
const menuRef = ref<HTMLDivElement | null>(null);
const openUpward = ref(false);
const menuStyle = ref<Record<string, string>>({});

const selectedOption = computed(() => props.options.find((option) => option.value === props.modelValue) ?? null);

const sizeClasses = computed(() => {
    if (props.size === 'sm') {
        return 'h-[36px] px-3 text-[12px]';
    }
    if (props.size === 'lg') {
        return 'h-[42px] px-3.5 text-[13px]';
    }
    return 'h-[40px] px-3.5 text-[13px]';
});

const variantClasses = computed(() => {
    if (props.variant === 'outlined') {
        return 'border border-[#D9D9D9] bg-white hover:border-[#5AACDB]';
    }
    return 'border border-transparent bg-[#EEEEEE] hover:bg-[#E7E9F0]';
});

const updateMenuPosition = () => {
    const trigger = triggerRef.value;
    if (!trigger) {
        return;
    }

    const rect = trigger.getBoundingClientRect();
    const estimatedMenuHeight = Math.min(252, props.options.length * 42 + 12);
    const spaceBelow = window.innerHeight - rect.bottom;
    const spaceAbove = rect.top;

    openUpward.value = spaceBelow < estimatedMenuHeight && spaceAbove > spaceBelow;

    const minWidth = Math.max(rect.width, 160);
    const maxLeft = Math.max(8, window.innerWidth - minWidth - 8);
    const left = Math.min(rect.left, maxLeft);

    if (openUpward.value) {
        menuStyle.value = {
            position: 'fixed',
            left: `${left}px`,
            bottom: `${window.innerHeight - rect.top + 6}px`,
            minWidth: `${rect.width}px`,
            maxWidth: `${Math.min(window.innerWidth - 16, Math.max(rect.width, 360))}px`,
        };
    } else {
        menuStyle.value = {
            position: 'fixed',
            left: `${left}px`,
            top: `${rect.bottom + 6}px`,
            minWidth: `${rect.width}px`,
            maxWidth: `${Math.min(window.innerWidth - 16, Math.max(rect.width, 360))}px`,
        };
    }
};

const findNextEnabledIndex = (start: number, step: 1 | -1): number => {
    const total = props.options.length;
    if (total === 0) {
        return -1;
    }

    for (let offset = 0; offset < total; offset += 1) {
        const index = (start + offset * step + total) % total;
        if (!props.options[index].disabled) {
            return index;
        }
    }

    return -1;
};

const openMenu = async () => {
    if (props.disabled) {
        return;
    }

    updateMenuPosition();
    isOpen.value = true;
    const currentIndex = props.options.findIndex((option) => option.value === props.modelValue && !option.disabled);
    highlightedIndex.value = currentIndex >= 0 ? currentIndex : findNextEnabledIndex(0, 1);

    await nextTick();
    updateMenuPosition();
    scrollHighlightedIntoView();
};

const closeMenu = (restoreFocus = false) => {
    if (!isOpen.value) {
        return;
    }

    isOpen.value = false;
    highlightedIndex.value = -1;

    if (restoreFocus) {
        triggerRef.value?.focus({ preventScroll: true });
    }
};

const toggleMenu = () => {
    if (isOpen.value) {
        closeMenu();
    } else {
        void openMenu();
    }
};

const selectOption = (option: DropdownOption<T>) => {
    if (option.disabled) {
        return;
    }

    emit('update:modelValue', option.value);
    closeMenu(true);
};

const scrollHighlightedIntoView = () => {
    const menu = menuRef.value;
    if (highlightedIndex.value < 0 || !menu) {
        return;
    }

    const optionEl = menu.querySelector<HTMLElement>(`[data-option-index="${highlightedIndex.value}"]`);
    if (!optionEl) {
        return;
    }

    const optionTop = optionEl.offsetTop;
    const optionBottom = optionTop + optionEl.offsetHeight;
    const viewTop = menu.scrollTop;
    const viewBottom = viewTop + menu.clientHeight;

    if (optionTop < viewTop) {
        menu.scrollTop = optionTop - 4;
    } else if (optionBottom > viewBottom) {
        menu.scrollTop = optionBottom - menu.clientHeight + 4;
    }
};

const handleTriggerKeydown = (event: KeyboardEvent) => {
    if (props.disabled) {
        return;
    }

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (!isOpen.value) {
            void openMenu();
            return;
        }
        highlightedIndex.value = findNextEnabledIndex(highlightedIndex.value + 1, 1);
        scrollHighlightedIntoView();
        return;
    }

    if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (!isOpen.value) {
            void openMenu();
            return;
        }
        highlightedIndex.value = findNextEnabledIndex(highlightedIndex.value - 1, -1);
        scrollHighlightedIntoView();
        return;
    }

    if (event.key === 'Home' && isOpen.value) {
        event.preventDefault();
        highlightedIndex.value = findNextEnabledIndex(0, 1);
        scrollHighlightedIntoView();
        return;
    }

    if (event.key === 'End' && isOpen.value) {
        event.preventDefault();
        highlightedIndex.value = findNextEnabledIndex(props.options.length - 1, -1);
        scrollHighlightedIntoView();
        return;
    }

    if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        if (!isOpen.value) {
            void openMenu();
            return;
        }
        const option = props.options[highlightedIndex.value];
        if (option && !option.disabled) {
            selectOption(option);
        }
        return;
    }

    if (event.key === 'Tab' && isOpen.value) {
        closeMenu();
    }
};

const handleDocumentMousedown = (event: MouseEvent) => {
    if (!isOpen.value) {
        return;
    }

    const target = event.target as Node | null;
    if (triggerRef.value?.contains(target) || menuRef.value?.contains(target)) {
        return;
    }

    closeMenu();
};

const handleDocumentKeydown = (event: KeyboardEvent) => {
    if (!isOpen.value) {
        return;
    }

    if (event.key === 'Escape') {
        event.preventDefault();
        event.stopImmediatePropagation();
        closeMenu(true);
    }
};

const handleViewportChange = () => {
    if (isOpen.value) {
        updateMenuPosition();
    }
};

watch(
    () => props.disabled,
    (isDisabled) => {
        if (isDisabled) {
            closeMenu();
        }
    },
);

onMounted(() => {
    document.addEventListener('mousedown', handleDocumentMousedown);
    window.addEventListener('keydown', handleDocumentKeydown, true);
    window.addEventListener('resize', handleViewportChange);
    window.addEventListener('scroll', handleViewportChange, true);
});

onUnmounted(() => {
    document.removeEventListener('mousedown', handleDocumentMousedown);
    window.removeEventListener('keydown', handleDocumentKeydown, true);
    window.removeEventListener('resize', handleViewportChange);
    window.removeEventListener('scroll', handleViewportChange, true);
});
</script>

<template>
    <div :class="['relative', fullWidth ? 'w-full' : 'inline-block']">
        <button
            :id="id"
            ref="triggerRef"
            type="button"
            role="combobox"
            :disabled="disabled"
            :aria-label="ariaLabel"
            :aria-expanded="isOpen"
            aria-haspopup="listbox"
            :class="[
                'flex w-full items-center justify-between gap-2 rounded-[8px] text-left font-normal text-[#444444] transition-all focus:outline-none disabled:cursor-not-allowed disabled:opacity-55',
                sizeClasses,
                variantClasses,
                hasError
                    ? 'border-[#F33E3E] ring-2 ring-[#F33E3E]/25'
                    : isOpen
                      ? 'border-[#5AACDB] bg-white ring-2 ring-[#5AACDB]/35'
                      : 'focus:ring-2 focus:ring-[#5AACDB]/40',
            ]"
            @click="toggleMenu"
            @keydown="handleTriggerKeydown"
        >
            <span :class="['truncate', selectedOption ? 'text-[#333333]' : 'text-[#B5B5B5]']">
                {{ selectedOption ? selectedOption.label : placeholder }}
            </span>
            <ChevronDown
                :class="[
                    'h-4 w-4 shrink-0 text-[#717173] transition-transform duration-150',
                    isOpen ? 'rotate-180 text-[#5AACDB]' : '',
                ]"
            />
        </button>

        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="opacity-0 scale-[0.98]"
                enter-to-class="opacity-100 scale-100"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="opacity-100 scale-100"
                leave-to-class="opacity-0 scale-[0.98]"
            >
                <div
                    v-if="isOpen"
                    ref="menuRef"
                    role="listbox"
                    :aria-label="ariaLabel"
                    :style="menuStyle"
                    :class="[
                        'fixed z-[70] max-h-[252px] overflow-y-auto rounded-[8px] border border-[#D9D9D9] bg-white p-1 font-poppins shadow-lg',
                        openUpward ? 'origin-bottom' : 'origin-top',
                    ]"
                >
                    <button
                        v-for="(option, index) in options"
                        :key="String(option.value)"
                        type="button"
                        role="option"
                        :data-option-index="index"
                        :disabled="option.disabled"
                        :aria-selected="option.value === modelValue"
                        :aria-disabled="option.disabled"
                        :class="[
                            'flex w-full items-center justify-between gap-2.5 rounded-[6px] px-3 py-2 text-left text-[13px] transition-colors',
                            option.disabled
                                ? 'cursor-not-allowed text-[#B5B5B5]'
                                : option.value === modelValue
                                  ? 'bg-[#EAF6FC] font-medium text-[#5AACDB]'
                                  : index === highlightedIndex
                                    ? 'bg-[#F1F4FF] text-[#333333]'
                                    : 'text-[#444444] hover:bg-[#F1F4FF] hover:text-[#333333]',
                        ]"
                        @mouseenter="!option.disabled && (highlightedIndex = index)"
                        @click="selectOption(option)"
                    >
                        <span class="min-w-0 flex-1">
                            <span class="block truncate">{{ option.label }}</span>
                            <span
                                v-if="option.description"
                                :class="[
                                    'mt-0.5 block truncate text-[11px] font-normal',
                                    option.disabled
                                        ? 'text-[#C4C4C4]'
                                        : option.value === modelValue
                                          ? 'text-[#5AACDB]/80'
                                          : 'text-[#717173]',
                                ]"
                            >
                                {{ option.description }}
                            </span>
                        </span>
                        <Check
                            v-if="option.value === modelValue"
                            class="h-3.5 w-3.5 shrink-0 text-[#5AACDB]"
                            :stroke-width="2.5"
                        />
                    </button>

                    <div v-if="options.length === 0" class="px-3 py-2 text-center text-[12px] text-[#717173]">
                        No options available
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
