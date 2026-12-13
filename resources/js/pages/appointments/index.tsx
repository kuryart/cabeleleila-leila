import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    create as appointmentsCreate,
    show as appointmentsShow,
    edit as appointmentsEdit,
    index as appointmentsIndex,
} from '@/actions/App/Http/Controllers/Client/AppointmentController';
import type {
    Appointment,
    AppointmentFilters,
    AppointmentStatus,
} from '@/types/appointment';
import type { Paginated } from '@/types/pagination';
import { confirm as adminConfirm } from '@/actions/App/Http/Controllers/Admin/AppointmentActionController';

type Props = {
    appointments: Paginated<Appointment>;
    filters: AppointmentFilters;
    is_admin: boolean;
};

const statusColor: Record<AppointmentStatus, string> = {
    pending: 'bg-yellow-100 text-yellow-800 border-yellow-200',
    confirmed: 'bg-blue-100 text-blue-800 border-blue-200',
    completed: 'bg-green-100 text-green-800 border-green-200',
    cancelled: 'bg-gray-100 text-gray-600 border-gray-200',
    no_show: 'bg-red-100 text-red-800 border-red-200',
};

const STATUS_LABELS: Record<AppointmentStatus, string> = {
    pending: 'Pendente',
    confirmed: 'Confirmado',
    completed: 'Concluído',
    cancelled: 'Cancelado',
    no_show: 'Não compareceu',
};

export default function AppointmentsIndex({
    appointments,
    filters,
    is_admin,
}: Props) {
    const [from, setFrom] = useState(filters.from);
    const [to, setTo] = useState(filters.to);
    const [status, setStatus] = useState<AppointmentFilters['status']>(
        filters.status ?? '',
    );
    const [client, setClient] = useState(filters.client ?? '');

    const applyFilters = (overrides?: Partial<AppointmentFilters>) => {
        const params = {
            from: overrides?.from ?? from,
            to: overrides?.to ?? to,
            status: overrides?.status ?? status,
            client: overrides?.client ?? client,
        };
        router.get(appointmentsIndex().url, params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const preset = (name: 'recent' | 'upcoming' | 'all') => {
        const today = new Date();
        const ymd = (d: Date) =>
            `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

        if (name === 'recent') {
            const start = new Date(today);
            start.setDate(start.getDate() - 30);
            setFrom(ymd(start));
            setTo(ymd(today));
            applyFilters({ from: ymd(start), to: ymd(today) });
        } else if (name === 'upcoming') {
            const end = new Date(today);
            end.setDate(end.getDate() + 60);
            setFrom(ymd(today));
            setTo(ymd(end));
            applyFilters({ from: ymd(today), to: ymd(end) });
        } else {
            setFrom('');
            setTo('');
            applyFilters({ from: '', to: '' });
        }
    };

    const clearFilters = () => {
        setFrom('');
        setTo('');
        setStatus('');
        applyFilters({ from: '', to: '', status: '' });
    };

    return (
        <div className="mr-5 ml-5">
            <Head title="Meus agendamentos" />

            <div className="mb-6 flex items-center justify-between">
                <h1 className="text-2xl font-semibold">Meus agendamentos</h1>
                <Link href={appointmentsCreate().url}>
                    <Button>Novo agendamento</Button>
                </Link>
            </div>

            <div className="mb-4 space-y-3">
                <div className="flex flex-wrap gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => preset('recent')}
                    >
                        Últimos 30 dias
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => preset('upcoming')}
                    >
                        Próximos
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => preset('all')}
                    >
                        Tudo
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={clearFilters}
                    >
                        Limpar filtros
                    </Button>
                </div>

                <div
                    className={`grid grid-cols-1 sm:grid-cols-2 ${
                        is_admin ? 'lg:grid-cols-5' : 'lg:grid-cols-4'
                    } items-end gap-3`}
                >
                    <div>
                        <label className="mb-1 block text-xs font-medium">
                            De
                        </label>
                        <input
                            type="date"
                            value={from}
                            onChange={(e) => setFrom(e.target.value)}
                            className="w-full rounded-md border px-3 py-2 text-sm"
                        />
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium">
                            Até
                        </label>
                        <input
                            type="date"
                            value={to}
                            onChange={(e) => setTo(e.target.value)}
                            className="w-full rounded-md border px-3 py-2 text-sm"
                        />
                    </div>

                    <div>
                        <label className="mb-1 block text-xs font-medium">
                            Status
                        </label>
                        <select
                            value={status}
                            onChange={(e) =>
                                setStatus(
                                    e.target
                                        .value as AppointmentFilters['status'],
                                )
                            }
                            className="w-full rounded-md border px-3 py-2 text-sm"
                        >
                            <option value="">Todos</option>
                            {(
                                Object.keys(
                                    STATUS_LABELS,
                                ) as AppointmentStatus[]
                            ).map((s) => (
                                <option key={s} value={s}>
                                    {STATUS_LABELS[s]}
                                </option>
                            ))}
                        </select>
                    </div>

                    {is_admin && (
                        <div>
                            <label className="mb-1 block text-xs font-medium">
                                Cliente
                            </label>
                            <input
                                type="text"
                                value={client}
                                onChange={(e) => setClient(e.target.value)}
                                placeholder="Nome do cliente"
                                className="w-full rounded-md border px-3 py-2 text-sm"
                            />
                        </div>
                    )}

                    <div>
                        <Button
                            type="button"
                            onClick={() => applyFilters()}
                            className="w-full"
                        >
                            Filtrar
                        </Button>
                    </div>
                </div>
            </div>

            {appointments.data.length === 0 ? (
                <p className="py-8 text-center text-muted-foreground">
                    Nenhum agendamento encontrado com esses filtros.
                </p>
            ) : (
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted">
                            <tr>
                                <th className="px-4 py-3 text-left">Data</th>
                                {is_admin && (
                                    <th className="px-4 py-3 text-left">
                                        Cliente
                                    </th>
                                )}
                                <th className="px-4 py-3 text-left">
                                    Serviços
                                </th>
                                <th className="px-4 py-3 text-left">Duração</th>
                                <th className="px-4 py-3 text-left">Total</th>
                                <th className="px-4 py-3 text-left">Status</th>
                                <th className="px-4 py-3 text-right">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            {appointments.data.map((a) => (
                                <tr
                                    key={a.id}
                                    className="border-t hover:bg-muted/50"
                                >
                                    <td className="px-4 py-3">
                                        <Link
                                            href={appointmentsShow(a.id).url}
                                            className="font-medium hover:underline"
                                        >
                                            {a.scheduled_at_label}
                                        </Link>
                                    </td>
                                    {is_admin && (
                                        <td className="px-4 py-3">
                                            {a.client_name}
                                        </td>
                                    )}
                                    <td className="px-4 py-3">
                                        {a.items
                                            .map((i) => i.service_name)
                                            .join(', ')}
                                    </td>
                                    <td className="px-4 py-3">
                                        {a.total_duration_minutes} min
                                    </td>
                                    <td className="px-4 py-3">
                                        {a.total_formatted}
                                    </td>
                                    <td className="px-4 py-3">
                                        <Badge
                                            variant="outline"
                                            className={statusColor[a.status]}
                                        >
                                            {a.status_label}
                                        </Badge>
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        <Link
                                            href={appointmentsShow(a.id).url}
                                            className="mr-3 text-primary hover:underline"
                                        >
                                            Ver
                                        </Link>
                                        {a.can_change && (
                                            <Link
                                                href={
                                                    appointmentsEdit(a.id).url
                                                }
                                                className="mr-3 text-primary hover:underline"
                                            >
                                                Editar
                                            </Link>
                                        )}
                                        {a.can_confirm &&
                                            a.status === 'pending' && (
                                                <button
                                                    type="button"
                                                    onClick={() => {
                                                        if (
                                                            confirm(
                                                                'Confirmar este agendamento? O cliente receberá um e-mail.',
                                                            )
                                                        ) {
                                                            router.post(
                                                                adminConfirm(
                                                                    a.id,
                                                                ).url,
                                                                {},
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            );
                                                        }
                                                    }}
                                                    className="font-medium text-green-700 hover:underline"
                                                >
                                                    Confirmar
                                                </button>
                                            )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            <Pagination pagination={appointments} />
        </div>
    );
}

function Pagination({ pagination }: { pagination: Paginated<unknown> }) {
    if (pagination.last_page <= 1) return null;
    return (
        <div className="mt-4 flex flex-wrap gap-2">
            {pagination.links.map((link, i) => (
                <Link
                    key={i}
                    href={link.url ?? '#'}
                    preserveScroll
                    preserveState
                    className={`rounded border px-3 py-1 text-sm ${
                        link.active
                            ? 'bg-primary text-primary-foreground'
                            : 'hover:bg-muted'
                    } ${!link.url ? 'pointer-events-none opacity-50' : ''}`}
                    dangerouslySetInnerHTML={{ __html: link.label }}
                />
            ))}
        </div>
    );
}
