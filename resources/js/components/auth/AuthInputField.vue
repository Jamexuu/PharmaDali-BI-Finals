<script setup lang="ts">
import FormFieldError from '@/components/auth/FormFieldError.vue';
import { computed, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        id: string;
        name: string;
        label: string;
        modelValue: string;
        type?: string;
        placeholder?: string;
        autocomplete?: string;
        autofocus?: boolean;
        error?: string;
        invalid?: boolean;
    }>(),
    {
        type: 'text',
        placeholder: '',
        autocomplete: undefined,
        autofocus: false,
        error: '',
        invalid: false,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
    blur: [];
}>();

const slots = defineSlots<{
    suffix?: () => unknown;
}>();

const inputEl = ref<HTMLInputElement | null>(null);

const hasError = computed(() => Boolean(props.error || props.invalid));
const errorId = computed(() => `${props.id}-error`);
const hasSuffix = computed(() => Boolean(slots.suffix));

const onInput = (event: Event) => {
    const target = event.target as HTMLInputElement;
    emit('update:modelValue', target.value);
};

defineExpose({
    focus: () => inputEl.value?.focus(),
});
</script>

<template>
    <div>
        <label :for="id" class="mb-1.5 block text-[13px] font-medium text-[#444444]">{{ label }}</label>
        <div class="relative">
            <input
                :id="id"
                ref="inputEl"
                :value="modelValue"
                :type="type"
                :name="name"
                :autocomplete="autocomplete"
                :autofocus="autofocus"
                :placeholder="placeholder"
                :aria-invalid="hasError"
                :aria-describedby="error ? errorId : undefined"
                :class="[
                    'h-[46px] w-full rounded-[8px] border-0 text-[14px] text-[#444444] transition-all placeholder:text-[#B5B5B5] focus:outline-none',
                    hasSuffix ? 'pl-5 pr-12' : 'px-5',
                    hasError
                        ? 'bg-[#FFF5F5] ring-1 ring-[#F33E3E] focus:ring-2 focus:ring-[#F33E3E]/40'
                        : 'bg-[#EEEEEE] focus:ring-2 focus:ring-[#5AACDB]/40',
                ]"
                @input="onInput"
                @blur="emit('blur')"
            />
            <slot name="suffix" />
        </div>
        <FormFieldError :id="errorId" :message="error" />
    </div>
</template>
