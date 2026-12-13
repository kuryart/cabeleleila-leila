export type UserRole = 'admin' | 'client';

export type AuthUser = {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    must_change_password: boolean;
    email_verified_at: string | null;
};

export function isAdmin(user: AuthUser | null | undefined): boolean {
    return user?.role === 'admin';
}
