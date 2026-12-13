export type DashboardSummary = {
    total_appointments: number;
    revenue_expected_cents: number;
    revenue_realized_cents: number;
    occupancy_percent: number;
};

export type DailyMetric = {
    date: string;
    label: string;
    appointments: number;
    revenue_cents: number;
};

export type TopService = {
    name: string;
    count: number;
    revenue_cents: number;
};
