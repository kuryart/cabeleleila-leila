import { Head, Link, useForm } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Calendar } from '@/components/ui/calendar';
import { Checkbox } from '@/components/ui/checkbox';
import {
    update as appointmentsUpdate,
    show as appointmentsShow,
} from '@/actions/App/Http/Controllers/Client/AppointmentController';
import type { Service } from '@/types/service';
import type { Appointment, Slot } from '@/types/appointment';

type Props = {
    appointment: Appointment;
    availableDates: string[];
    services: Service[];
    slotsEndpoint: string;
};

const toYmd = (d: Date) => {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
};

export default function EditAppointment({
    appointment,
    availableDates,
    services,
    slotsEndpoint,
}: Props) {
    const initial = new Date(appointment.scheduled_at);
    const [date, setDate] = useState<Date | undefined>(initial);
    const [time, setTime] = useState<string | null>(
        `${String(initial.getHours()).padStart(2, '0')}:${String(initial.getMinutes()).padStart(2, '0')}`,
    );
    const [serviceIds, setServiceIds] = useState<number[]>(
        appointment.items
            .map((i) => services.find((s) => s.name === i.service_name)?.id)
            .filter(Boolean) as number[],
    );
    const [slots, setSlots] = useState<Slot[]>([]);
    const [loadingSlots, setLoadingSlots] = useState(false);

    const availableDateSet = useMemo(
        () => new Set(availableDates),
        [availableDates],
    );

    const { data, setData, put, processing, errors } = useForm({
        date: toYmd(initial),
        time: `${String(initial.getHours()).padStart(2, '0')}:${String(initial.getMinutes()).padStart(2, '0')}`,
        service_ids: serviceIds,
    });

    useEffect(() => {
        if (!date) return;
        setData('date', toYmd(date));
        setLoadingSlots(true);
        fetch(`${slotsEndpoint}?date=${toYmd(date)}`)
            .then((r) => r.json())
            .then((payload: { slots: Slot[] }) => {
                setSlots(payload.slots.filter((s) => s.available));
            })
            .catch((error) => {
                console.error('Falha ao carregar horários:', error);
            })
            .finally(() => setLoadingSlots(false));
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [date]);

    const handleTime = (t: string) => {
        setTime(t);
        setData('time', t);
    };

    const toggleService = (id: number) => {
        const next = serviceIds.includes(id)
            ? serviceIds.filter((sid) => sid !== id)
            : [...serviceIds, id];
        setServiceIds(next);
        setData('service_ids', next);
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        put(appointmentsUpdate(appointment.id).url);
    };

    const disabledDate = (d: Date) => {
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        if (d < today) return true;
        return !availableDateSet.has(toYmd(d)) && toYmd(d) !== data.date;
    };

    if (!appointment.can_change) {
        return (
            <>
                <Head title="Editar agendamento" />
                <Card>
                    <CardContent className="space-y-3 p-6">
                        <p className="font-medium">
                            Alteração indisponível pelo site.
                        </p>
                        <p className="text-sm text-muted-foreground">
                            Faltam menos de 2 dias para o agendamento ou ele já
                            foi finalizado. Entre em contato pelo telefone.
                        </p>
                        <Link
                            href={appointmentsShow(appointment.id).url}
                            className="underline"
                        >
                            Ver agendamento
                        </Link>
                    </CardContent>
                </Card>
            </>
        );
    }

    return (
        <div className="mr-5 ml-5">
            <Head title="Editar agendamento" />

            <h1 className="mb-6 text-2xl font-semibold">Editar agendamento</h1>

            <form
                onSubmit={submit}
                className="grid grid-cols-1 gap-6 lg:grid-cols-2"
            >
                <Card>
                    <CardHeader>
                        <CardTitle>Data</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Calendar
                            mode="single"
                            selected={date}
                            onSelect={setDate}
                            disabled={disabledDate}
                        />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Horário</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {loadingSlots ? (
                            <p className="text-sm text-muted-foreground">
                                Carregando…
                            </p>
                        ) : slots.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Sem horários disponíveis.
                            </p>
                        ) : (
                            <div className="grid grid-cols-4 gap-2">
                                {slots.map((slot) => (
                                    <Button
                                        key={slot.time}
                                        type="button"
                                        variant={
                                            time === slot.time
                                                ? 'default'
                                                : 'outline'
                                        }
                                        onClick={() => handleTime(slot.time)}
                                    >
                                        {slot.time}
                                    </Button>
                                ))}
                            </div>
                        )}
                        {errors.time && (
                            <p className="mt-2 text-sm text-red-600">
                                {errors.time}
                            </p>
                        )}
                    </CardContent>
                </Card>

                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>Serviços</CardTitle>
                    </CardHeader>
                    <CardContent className="grid grid-cols-1 gap-3 md:grid-cols-2">
                        {services.map((s) => (
                            <label
                                key={s.id}
                                className="flex cursor-pointer items-center gap-3 rounded border p-3 hover:bg-muted"
                            >
                                <Checkbox
                                    checked={serviceIds.includes(s.id)}
                                    onCheckedChange={() => toggleService(s.id)}
                                />
                                <span className="flex-1">
                                    <span className="font-medium">
                                        {s.name}
                                    </span>
                                    <span className="ml-2 text-sm text-muted-foreground">
                                        {s.duration_minutes}min ·{' '}
                                        {s.price_formatted}
                                    </span>
                                </span>
                            </label>
                        ))}
                    </CardContent>
                </Card>

                <div className="flex justify-between lg:col-span-2">
                    <Link href={appointmentsShow(appointment.id).url}>
                        <Button type="button" variant="ghost">
                            Cancelar
                        </Button>
                    </Link>
                    <Button
                        type="submit"
                        disabled={
                            processing ||
                            !date ||
                            !time ||
                            serviceIds.length === 0
                        }
                    >
                        {processing ? 'Salvando…' : 'Salvar alterações'}
                    </Button>
                </div>
            </form>
        </div>
    );
}
