import { composeRules, email, maxLength, minLength, required, requiredRaw, type ValidationRule } from './rules';

export type LoginField = 'email' | 'password';

export type FieldValidatorMap<K extends string> = Record<K, ValidationRule<string>>;

export const loginValidators: FieldValidatorMap<LoginField> = {
    email: composeRules(
        required('Admin ID is required.'),
        maxLength(255, 'Admin ID must not exceed 255 characters.'),
        email('Please enter a valid Admin ID (email address).'),
    ),
    password: composeRules(requiredRaw('Password is required.'), minLength(6, 'Password must be at least 6 characters.')),
};

export const isAuthServerError = (message?: string): boolean => {
    if (!message) {
        return false;
    }

    return /^(Invalid |Too many |These credentials)/i.test(message);
};
