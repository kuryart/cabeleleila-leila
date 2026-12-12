export type { Paginated } from "./pagination";

export type Service = {
    id: number;
    name: string;
    description: string | null;
    duration_minutes: number;
    price_cents: number;
    price_formatted: string;
    active: boolean;
    created_at: string;
    updated_at: string;
};
