export type AppointmentStatus =
    | 'pending'
    | 'confirmed'
    | 'completed'
    | 'cancelled'
    | 'no_show';
export type ServiceStatus =
    | 'pending'
    | 'in_progress'
    | 'completed'
    | 'cancelled';

export type AppointmentItem = {
    id: number;
    service_name: string;
    duration_minutes: number;
    price_cents: number;
    price_formatted: string;
    status: ServiceStatus;
    status_label: string;
};

export type Appointment = {
    id: number;
    scheduled_at: string;
    scheduled_at_label: string;
    status: AppointmentStatus;
    status_label: string;
    total_duration_minutes: number;
    total_cents: number;
    total_formatted: string;
    notes: string | null;
    confirmed_at: string | null;
    confirmed_at_label: string | null;
    confirmed_by_name: string | null;
    client_name: string | null;
    can_change: boolean;
    can_cancel: boolean;
    can_confirm: boolean;
    can_update_item_status: boolean;
    can_reopen: boolean;
    items: AppointmentItem[];
};

export type AppointmentFilters = {
    from: string;
    to: string;
    status: '' | AppointmentStatus;
    client: string;
};

export type Slot = { time: string; available: boolean };
