import { isAuthServerError, loginValidators, type FieldValidatorMap, type LoginField } from '@/lib/validation/auth';
import { useForm } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

export interface UseLoginFormOptions {
    validators?: FieldValidatorMap<LoginField>;
    onValidationFailed?: (firstInvalidField: LoginField) => void;
}

export function useLoginForm(options: UseLoginFormOptions = {}) {
    const validators = options.validators ?? loginValidators;
    const hasSubmitted = ref(false);

    const form = useForm({
        admin_id: '',
        password: '',
    });

    const touched = reactive<Record<LoginField, boolean>>({
        admin_id: false,
        password: false,
    });

    const clientErrors = reactive<Record<LoginField, string>>({
        admin_id: '',
        password: '',
    });

    const validateField = (field: LoginField): string => {
        const error = validators[field](form[field]) ?? '';
        clientErrors[field] = error;
        return error;
    };

    const authError = computed(() => {
        if (clientErrors.admin_id) {
            return '';
        }

        return isAuthServerError(form.errors.admin_id) ? (form.errors.admin_id ?? '') : '';
    });

    const adminIdError = computed(() => {
        if (clientErrors.admin_id) {
            return clientErrors.admin_id;
        }

        return isAuthServerError(form.errors.admin_id) ? '' : (form.errors.admin_id ?? '');
    });

    const passwordError = computed(() => clientErrors.password || form.errors.password || '');

    const handleBlur = (field: LoginField) => {
        touched[field] = true;
        validateField(field);
    };

    const handleInput = (field: LoginField) => {
        if (form.errors[field]) {
            form.clearErrors(field);
        }

        if (field === 'password' && authError.value) {
            form.clearErrors('admin_id');
        }

        if (touched[field] || hasSubmitted.value) {
            validateField(field);
        }
    };

    const validate = (): boolean => {
        hasSubmitted.value = true;
        touched.admin_id = true;
        touched.password = true;

        const adminIdValidationError = validateField('admin_id');
        const passwordValidationError = validateField('password');

        if (adminIdValidationError) {
            options.onValidationFailed?.('admin_id');
            return false;
        }

        if (passwordValidationError) {
            options.onValidationFailed?.('password');
            return false;
        }

        form.admin_id = form.admin_id.trim().toUpperCase();
        return true;
    };

    const submit = (onComplete?: () => void) => {
        if (!validate()) {
            onComplete?.();
            return;
        }

        form.post(route('login'), {
            onFinish: () => {
                form.reset('password');
                touched.password = false;
                hasSubmitted.value = false;
                onComplete?.();
            },
        });
    };

    return {
        form,
        authError,
        adminIdError,
        passwordError,
        handleBlur,
        handleInput,
        validate,
        submit,
    };
}
