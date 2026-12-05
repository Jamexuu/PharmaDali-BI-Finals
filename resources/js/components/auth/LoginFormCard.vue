<script setup lang="ts">
import AuthInputField from '@/components/auth/AuthInputField.vue';
import FormAlert from '@/components/auth/FormAlert.vue';
import LoginConfirmModal from '@/components/auth/LoginConfirmModal.vue';
import PasswordInputField from '@/components/auth/PasswordInputField.vue';
import { useLoginForm } from '@/composables/useLoginForm';
import type { LoginField } from '@/lib/validation/auth';
import { ref } from 'vue';

defineProps<{
    status?: string;
}>();

const adminIdField = ref<InstanceType<typeof AuthInputField> | null>(null);
const passwordField = ref<InstanceType<typeof PasswordInputField> | null>(null);
const showConfirmModal = ref(false);

const focusField = (field: LoginField) => {
    if (field === 'admin_id') {
        adminIdField.value?.focus();
    } else {
        passwordField.value?.focus();
    }
};

const { form, authError, adminIdError, passwordError, handleBlur, handleInput, validate, submit } = useLoginForm({
    onValidationFailed: focusField,
});

const updateField = (field: LoginField, value: string) => {
    form[field] = value;
    handleInput(field);
};

const handleRequestLogin = () => {
    if (!validate()) {
        return;
    }

    showConfirmModal.value = true;
};

const handleConfirmLogin = () => {
    submit(() => {
        showConfirmModal.value = false;
    });
};

const handleCancelLogin = () => {
    if (!form.processing) {
        showConfirmModal.value = false;
    }
};
</script>

<template>
    <form class="mt-12 w-full" novalidate @submit.prevent="handleRequestLogin">
        <div class="w-full rounded-[10px] border border-[#D9D9D9] bg-white px-6 pb-8 pt-9">
            <h1 class="mb-8 text-center text-[36px] font-medium leading-none text-[#5AACDB]">Log In</h1>

            <FormAlert v-if="status" variant="success" :message="status" />
            <FormAlert v-if="authError" variant="error" :message="authError" />

            <div class="space-y-5">
                <AuthInputField
                    ref="adminIdField"
                    id="admin_id"
                    name="admin_id"
                    label="Admin ID"
                    type="text"
                    autocomplete="username"
                    placeholder="ADM-****-*"
                    :autofocus="true"
                    :model-value="form.admin_id"
                    :error="adminIdError"
                    :invalid="Boolean(authError)"
                    @update:model-value="updateField('admin_id', $event)"
                    @blur="handleBlur('admin_id')"
                />

                <PasswordInputField
                    ref="passwordField"
                    id="password"
                    name="password"
                    label="Password"
                    placeholder="Password"
                    :model-value="form.password"
                    :error="passwordError"
                    :invalid="Boolean(authError)"
                    @update:model-value="updateField('password', $event)"
                    @blur="handleBlur('password')"
                />
            </div>

            <div class="mt-8 flex justify-center">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex h-[38px] min-w-[140px] items-center justify-center rounded-[6px] bg-[#5AACDB] px-7 text-[13px] font-medium text-white transition-colors hover:bg-[#4B9DCA] active:bg-[#428EB9] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{ form.processing ? 'Logging in...' : 'Mag-login' }}
                </button>
            </div>
        </div>
    </form>

    <LoginConfirmModal
        v-if="showConfirmModal"
        :admin-id="form.admin_id"
        :processing="form.processing"
        @confirm="handleConfirmLogin"
        @cancel="handleCancelLogin"
    />
</template>
