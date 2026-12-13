import { usePage } from '@inertiajs/react';
import type { AuthUser } from '@/lib/roles';

export function useAuth(): { user: AuthUser } {
    return usePage<{ auth: { user: AuthUser } }>().props.auth;
}
