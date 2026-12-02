<script setup lang="ts">
import AuthInputField from '@/components/auth/AuthInputField.vue';
import { Eye, EyeOff } from 'lucide-vue-next';
import { ref } from 'vue';

withDefaults(
    defineProps<{
        id: string;
        name: string;
        label: string;
        modelValue: string;
        placeholder?: string;
        autocomplete?: string;
        error?: string;
        invalid?: boolean;
    }>(),
    {
        placeholder: 'Password',
        autocomplete: 'current-password',
        error: '',
        invalid: false,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
    blur: [];
}>();

const showPassword = ref(false);
const fieldRef = ref<InstanceType<typeof AuthInputField> | null>(null);

defineExpose({
    focus: () => fieldRef.value?.focus(),
});
</script>

<template>
    <AuthInputField
        ref="fieldRef"
        :id="id"
        :name="name"
        :label="label"
        :model-value="modelValue"
        :type="showPassword ? 'text' : 'password'"
        :placeholder="placeholder"
        :autocomplete="autocomplete"
        :error="error"
        :invalid="invalid"
        @update:model-value="emit('update:modelValue', $event)"
        @blur="emit('blur')"
    >
        <template #suffix>
            <button
                type="button"
                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                class="absolute right-4 top-1/2 -translate-y-1/2 text-[#717173] transition-colors hover:text-[#444444] focus:outline-none"
                @click="showPassword = !showPassword"
            >
                <EyeOff v-if="showPassword" class="h-[20px] w-[20px]" :stroke-width="1.8" />
                <Eye v-else class="h-[20px] w-[20px]" :stroke-width="1.8" />
            </button>
        </template>
    </AuthInputField>
</template>
