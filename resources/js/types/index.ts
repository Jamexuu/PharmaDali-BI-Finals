import type { PageProps } from '@inertiajs/core';

export interface Auth {
    user: User | null;
}

export interface FlashMessages {
    status?: string | null;
    error?: string | null;
}

export interface SharedData extends PageProps {
    name: string;
    auth: Auth;
    flash?: FlashMessages;
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
}

export interface User {
    id: number;
    admin_id: string;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}
