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
        email: '',
        password: '',
    });

    const touched = reactive<Record<LoginField, boolean>>({
        email: false,
        password: false,
    });

    const clientErrors = reactive<Record<LoginField, string>>({
        email: '',
        password: '',
    });

    const validateField = (field: LoginField): string => {
        const error = validators[field](form[field]) ?? '';
        clientErrors[field] = error;
        return error;
    };

    const authError = computed(() => {
        if (clientErrors.email) {
            return '';
        }

        return isAuthServerError(form.errors.email) ? (form.errors.email ?? '') : '';
    });

    const emailError = computed(() => {
        if (clientErrors.email) {
            return clientErrors.email;
        }

        return isAuthServerError(form.errors.email) ? '' : (form.errors.email ?? '');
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
            form.clearErrors('email');
        }

        if (touched[field] || hasSubmitted.value) {
            validateField(field);
        }
    };

    const submit = () => {
        hasSubmitted.value = true;
        touched.email = true;
        touched.password = true;

        const emailValidationError = validateField('email');
        const passwordValidationError = validateField('password');

        if (emailValidationError) {
            options.onValidationFailed?.('email');
            return;
        }

        if (passwordValidationError) {
            options.onValidationFailed?.('password');
            return;
        }

        form.email = form.email.trim();

        form.post(route('login'), {
            onFinish: () => {
                form.reset('password');
                touched.password = false;
                hasSubmitted.value = false;
            },
        });
    };

    return {
        form,
        authError,
        emailError,
        passwordError,
        handleBlur,
        handleInput,
        submit,
    };
}
