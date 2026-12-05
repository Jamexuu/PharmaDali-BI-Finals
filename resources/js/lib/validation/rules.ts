export type ValidationRule<T = string> = (value: T) => string | null;

export const required = (message: string): ValidationRule<string> => {
    return (value) => (value.trim().length > 0 ? null : message);
};

export const requiredRaw = (message: string): ValidationRule<string> => {
    return (value) => (value.length > 0 ? null : message);
};

export const email = (message: string): ValidationRule<string> => {
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    return (value) => (emailPattern.test(value.trim()) ? null : message);
};

export const pattern = (regex: RegExp, message: string): ValidationRule<string> => {
    return (value) => (regex.test(value.trim()) ? null : message);
};

export const minLength = (min: number, message: string): ValidationRule<string> => {
    return (value) => (value.length >= min ? null : message);
};

export const maxLength = (max: number, message: string): ValidationRule<string> => {
    return (value) => (value.trim().length <= max ? null : message);
};

export const composeRules = <T = string>(...rules: ValidationRule<T>[]): ValidationRule<T> => {
    return (value) => {
        for (const rule of rules) {
            const error = rule(value);
            if (error !== null) {
                return error;
            }
        }

        return null;
    };
};
