import { composeRules, maxLength, minLength, pattern, required, requiredRaw, type ValidationRule } from './rules';

export type LoginField = 'admin_id' | 'password';

export type FieldValidatorMap<K extends string> = Record<K, ValidationRule<string>>;

export const ADMIN_ID_PATTERN = /^ADM-[A-Z0-9]{4}-[A-Z0-9]$/i;

export const loginValidators: FieldValidatorMap<LoginField> = {
    admin_id: composeRules(
        required('Admin ID is required.'),
        maxLength(255, 'Admin ID must not exceed 255 characters.'),
        pattern(ADMIN_ID_PATTERN, 'Admin ID must follow the format ADM-****-*.'),
    ),
    password: composeRules(requiredRaw('Password is required.'), minLength(6, 'Password must be at least 6 characters.')),
};

export const isAuthServerError = (message?: string): boolean => {
    if (!message) {
        return false;
    }

    return /^(Invalid |Too many |These credentials)/i.test(message);
};
