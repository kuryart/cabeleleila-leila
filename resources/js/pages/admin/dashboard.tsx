import { Head, router } from '@inertiajs/react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import {
    LineChart,
    Line,
    XAxis,
    YAxis,
    CartesianGrid,
    Tooltip,
    ResponsiveContainer,
} from 'recharts';
import { index as adminDashboard } from '@/actions/App/Http/Controllers/Admin/DashboardController';
import type {
    DashboardSummary,
    DailyMetric,
    TopService,
} from '@/types/dashboard';
import { useEffect, useState } from 'react';

type Props = {
    weekLabel: string;
    weekOffset: number;
    summary: DashboardSummary;
    daily: DailyMetric[];
    topServices: TopService[];
};

const formatMoney = (cents: number) =>
    `R$ ${(cents / 100).toFixed(2).replace('.', ',')}`;

export default function AdminDashboard({
    weekLabel,
    weekOffset,
    summary,
    daily,
    topServices,
}: Props) {
    const [isMounted, setIsMounted] = useState(false);

    useEffect(() => {
        setIsMounted(true);
    }, []);

    const changeWeek = (offset: number) => {
        router.get(
            adminDashboard().url,
            { week: offset },
            { preserveState: true },
        );
    };

    return (
        <div className="mr-5 ml-5">
            <Head title="Dashboard Gerencial" />

            <div className="mb-6 flex items-center justify-between">
                <h1 className="text-2xl font-semibold">Desempenho Semanal</h1>
                <div className="flex items-center gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={() => changeWeek(weekOffset - 1)}
                    >
                        &larr; Anterior
                    </Button>
                    <span className="px-4 text-sm font-medium">
                        {weekLabel}
                    </span>
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={() => changeWeek(weekOffset + 1)}
                    >
                        Próxima &rarr;
                    </Button>
                </div>
            </div>

            <div className="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <Card>
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm text-muted-foreground">
                            Agendamentos
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p className="text-3xl font-bold">
                            {summary.total_appointments}
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm text-muted-foreground">
                            Receita Prevista
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p className="text-3xl font-bold">
                            {formatMoney(summary.revenue_expected_cents)}
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm text-muted-foreground">
                            Receita Realizada
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p className="text-3xl font-bold text-green-600">
                            {formatMoney(summary.revenue_realized_cents)}
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm text-muted-foreground">
                            Taxa de Ocupação
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p className="text-3xl font-bold">
                            {summary.occupancy_percent}%
                        </p>
                    </CardContent>
                </Card>
            </div>

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>Agendamentos por dia</CardTitle>
                    </CardHeader>
                    <CardContent className="h-80">
                        {isMounted ? (
                            <ResponsiveContainer width="100%" height="100%">
                                <LineChart
                                    data={daily}
                                    margin={{
                                        top: 10,
                                        right: 30,
                                        left: 0,
                                        bottom: 0,
                                    }}
                                >
                                    <CartesianGrid
                                        strokeDasharray="3 3"
                                        vertical={false}
                                    />
                                    <XAxis
                                        dataKey="label"
                                        tickLine={false}
                                        axisLine={false}
                                    />
                                    <YAxis
                                        tickLine={false}
                                        axisLine={false}
                                        allowDecimals={false}
                                    />
                                    <Tooltip
                                        formatter={(value) => [
                                            value ?? 0,
                                            'Agendamentos',
                                        ]}
                                        labelFormatter={(label) =>
                                            typeof label === 'string'
                                                ? `Dia: ${label}`
                                                : ''
                                        }
                                    />
                                    <Line
                                        type="monotone"
                                        dataKey="appointments"
                                        stroke="hsl(var(--primary))"
                                        strokeWidth={3}
                                        dot={{ r: 4 }}
                                        activeDot={{ r: 6 }}
                                    />
                                </LineChart>
                            </ResponsiveContainer>
                        ) : (
                            <div className="flex h-full items-center justify-center text-sm text-muted-foreground">
                                Carregando gráfico…
                            </div>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Top Serviços</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {topServices.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Nenhum serviço agendado nesta semana.
                            </p>
                        ) : (
                            <div className="space-y-4">
                                {topServices.map((s, i) => (
                                    <div
                                        key={s.name}
                                        className="flex items-center justify-between"
                                    >
                                        <div className="flex items-center gap-3">
                                            <span className="flex h-6 w-6 items-center justify-center rounded-full bg-muted text-xs font-medium">
                                                {i + 1}
                                            </span>
                                            <div>
                                                <p className="text-sm font-medium">
                                                    {s.name}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {s.count} agendamentos
                                                </p>
                                            </div>
                                        </div>
                                        <span className="text-sm font-medium">
                                            {formatMoney(s.revenue_cents)}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}
