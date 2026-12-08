import type { PageProps } from '@inertiajs/core';

export type Role = 'player' | 'owner' | 'admin';

export interface AuthProps extends PageProps {
    auth: {
        user: {
            id: number;
            name: string;
            email: string;
            role: Role;
            avatar: string | null;
        } | null;
    };
    flash: {
        success?: string;
        error?: string;
        info?: string;
    };
    unreadNotifications: number;
}

export interface Pagination {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
}
