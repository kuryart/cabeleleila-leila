import { Head, Link, router } from "@inertiajs/react";
import AppLayout from "@/layouts/app-layout";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import {
    index as appointmentsIndex,
    edit as appointmentsEdit,
    cancel as appointmentsCancel,
} from "@/actions/App/Http/Controllers/Client/AppointmentController";
import {
    confirm as adminConfirm,
    updateItemStatus as adminUpdateItemStatus,
} from "@/actions/App/Http/Controllers/Admin/AppointmentActionController";
import type {
    Appointment,
    AppointmentStatus,
    ServiceStatus,
} from "@/types/appointment";

const statusColor: Record<AppointmentStatus, string> = {
    pending: "bg-yellow-100 text-yellow-800",
    confirmed: "bg-blue-100 text-blue-800",
    completed: "bg-green-100 text-green-800",
    cancelled: "bg-gray-100 text-gray-600",
    no_show: "bg-red-100 text-red-800",
};

const itemStatusLabel: Record<ServiceStatus, string> = {
    pending: "Pendente",
    in_progress: "Em andamento",
    completed: "Concluído",
    cancelled: "Cancelado",
};

const nextStatuses: Record<ServiceStatus, ServiceStatus[]> = {
    pending: ["in_progress", "cancelled"],
    in_progress: ["completed", "cancelled"],
    completed: ["pending"],
    cancelled: ["pending"],
};

export default function ShowAppointment({
    appointment,
}: {
    appointment: Appointment;
}) {
    const handleCancel = () => {
        if (confirm("Cancelar este agendamento?")) {
            router.delete(appointmentsCancel(appointment.id).url);
        }
    };

    const handleConfirm = () => {
        if (
            confirm("Confirmar este agendamento? O cliente receberá um e-mail.")
        ) {
            router.post(adminConfirm(appointment.id).url);
        }
    };

    const handleItemStatus = (itemId: number, status: ServiceStatus) => {
        router.patch(
            adminUpdateItemStatus({ appointment: appointment.id, item: itemId })
                .url,
            { status },
            { preserveScroll: true },
        );
    };

    return (
        <div className="mr-5 ml-5">
            <Head title="Agendamento" />

            <div className="flex items-center justify-between mb-6">
                <h1 className="text-2xl font-semibold">
                    Agendamento #{appointment.id}
                </h1>
                <Link
                    href={appointmentsIndex().url}
                    className="text-sm underline"
                >
                    Voltar
                </Link>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle className="flex flex-wrap items-center gap-3">
                        {appointment.scheduled_at_label}
                        <Badge
                            variant="outline"
                            className={statusColor[appointment.status]}
                        >
                            {appointment.status_label}
                        </Badge>
                        {appointment.client_name && (
                            <span className="text-sm font-normal text-muted-foreground">
                                Cliente: {appointment.client_name}
                            </span>
                        )}
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                    <div>
                        <p className="text-sm font-medium mb-2">Serviços</p>
                        <ul className="space-y-1">
                            {appointment.items.map((item) => (
                                <li
                                    key={item.id}
                                    className="flex flex-wrap items-center justify-between gap-2 text-sm border-b pb-1"
                                >
                                    <span>
                                        {item.service_name}
                                        <span className="text-muted-foreground ml-2">
                                            ({item.duration_minutes}min ·{" "}
                                            {item.price_formatted})
                                        </span>
                                    </span>

                                    {appointment.can_update_item_status ? (
                                        <select
                                            value={item.status}
                                            onChange={(e) =>
                                                handleItemStatus(
                                                    item.id,
                                                    e.target
                                                        .value as ServiceStatus,
                                                )
                                            }
                                            className="rounded-md border px-2 py-1 text-xs"
                                        >
                                            <option value={item.status}>
                                                {itemStatusLabel[item.status]}
                                            </option>
                                            {nextStatuses[item.status].map(
                                                (s) => (
                                                    <option key={s} value={s}>
                                                        {itemStatusLabel[s]}
                                                    </option>
                                                ),
                                            )}
                                        </select>
                                    ) : (
                                        <span className="text-xs text-muted-foreground">
                                            {item.status_label}
                                        </span>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </div>

                    <div className="flex justify-between text-sm">
                        <span>Duração total</span>
                        <span>{appointment.total_duration_minutes} min</span>
                    </div>
                    <div className="flex justify-between font-medium">
                        <span>Total</span>
                        <span>{appointment.total_formatted}</span>
                    </div>

                    {appointment.confirmed_at_label && (
                        <p className="text-sm text-green-700">
                            Confirmado
                            {appointment.confirmed_by_name
                                ? ` por ${appointment.confirmed_by_name}`
                                : ""}{" "}
                            em {appointment.confirmed_at_label}.
                        </p>
                    )}

                    <div className="flex flex-wrap gap-2 pt-4">
                        {appointment.can_confirm &&
                            appointment.status === "pending" && (
                                <Button onClick={handleConfirm}>
                                    Confirmar agendamento
                                </Button>
                            )}
                        {appointment.can_change && (
                            <Link href={appointmentsEdit(appointment.id).url}>
                                <Button variant="outline">Alterar</Button>
                            </Link>
                        )}
                        {appointment.can_cancel && (
                            <Button
                                variant="destructive"
                                onClick={handleCancel}
                            >
                                Cancelar
                            </Button>
                        )}
                        {!appointment.can_change &&
                            !appointment.can_cancel &&
                            !appointment.can_confirm && (
                                <p className="text-sm text-muted-foreground">
                                    Alterações e cancelamentos só podem ser
                                    feitos até 2 dias antes. Ligue para o salão.
                                </p>
                            )}
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
