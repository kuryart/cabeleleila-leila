import { Head, useForm } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Calendar } from '@/components/ui/calendar';
import { Checkbox } from '@/components/ui/checkbox';
import { store as appointmentsStore } from '@/actions/App/Http/Controllers/Client/AppointmentController';
import type { Service } from '@/types/service';
import type { Slot } from '@/types/appointment';

type Client = { id: number; name: string };

type Props = {
    availableDates: string[];
    services: Service[];
    slotsEndpoint: string;
    suggestEndpoint: string;
    is_admin: boolean;
    clients: Client[];
};

const toYmd = (d: Date) => {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
};

export default function CreateAppointment({
    availableDates,
    services,
    slotsEndpoint,
    suggestEndpoint,
    is_admin,
    clients,
}: Props) {
    const [date, setDate] = useState<Date | undefined>();
    const [time, setTime] = useState<string | null>(null);
    const [serviceIds, setServiceIds] = useState<number[]>([]);
    const [slots, setSlots] = useState<Slot[]>([]);
    const [loadingSlots, setLoadingSlots] = useState(false);
    const [suggestion, setSuggestion] = useState<{
        date: string;
        label: string;
    } | null>(null);

    const availableDateSet = useMemo(
        () => new Set(availableDates),
        [availableDates],
    );

    // 💡 client_id incluído no formulário desde o início
    const { data, setData, post, processing, errors } = useForm({
        date: '',
        time: '',
        service_ids: [] as number[],
        client_id: '' as string,
    });

    useEffect(() => {
        if (!date) {
            setSlots([]);
            setTime(null);
            setData('date', '');
            setData('time', '');
            return;
        }

        setData('date', toYmd(date));
        setTime(null);
        setData('time', '');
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

    useEffect(() => {
        if (!date) {
            setSuggestion(null);
            return;
        }

        const controller = new AbortController();

        fetch(`${suggestEndpoint}?date=${toYmd(date)}`, {
            signal: controller.signal,
        })
            .then((r) => r.json())
            .then(
                (payload: {
                    suggested_date: string | null;
                    suggested_date_label: string | null;
                }) => {
                    if (
                        payload.suggested_date &&
                        payload.suggested_date_label
                    ) {
                        setSuggestion({
                            date: payload.suggested_date,
                            label: payload.suggested_date_label,
                        });
                    } else {
                        setSuggestion(null);
                    }
                },
            )
            .catch(() => {
                /* abortado — ignora */
            });

        return () => controller.abort();
    }, [date, suggestEndpoint]);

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
        post(appointmentsStore().url);
    };

    const selectedServices = services.filter((s) => serviceIds.includes(s.id));
    const totalDuration = selectedServices.reduce(
        (sum, s) => sum + s.duration_minutes,
        0,
    );
    const totalCents = selectedServices.reduce(
        (sum, s) => sum + s.price_cents,
        0,
    );

    const disabledDate = (d: Date) => {
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        if (d < today) return true;
        return !availableDateSet.has(toYmd(d));
    };

    // 💡 Se for admin, exige cliente selecionado
    const isSubmitDisabled =
        processing ||
        !date ||
        !time ||
        serviceIds.length === 0 ||
        (is_admin && !data.client_id);

    return (
        <div className="mr-5 ml-5">
            <Head title="Novo agendamento" />

            <h1 className="mb-6 text-2xl font-semibold">Novo agendamento</h1>

            <form
                onSubmit={submit}
                className="grid grid-cols-1 gap-6 lg:grid-cols-2"
            >
                {/* 💡 Card do cliente separado, no topo do grid */}
                {is_admin && (
                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>Para qual cliente?</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <select
                                value={data.client_id}
                                onChange={(e) =>
                                    setData('client_id', e.target.value)
                                }
                                className="w-full rounded-md border px-3 py-2"
                            >
                                <option value="">Selecione um cliente…</option>
                                {clients.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.name}
                                    </option>
                                ))}
                            </select>
                            {errors.client_id && (
                                <p className="mt-2 text-sm text-red-600">
                                    {errors.client_id}
                                </p>
                            )}
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>1. Escolha a data</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Calendar
                            mode="single"
                            selected={date}
                            onSelect={setDate}
                            disabled={disabledDate}
                            className="rounded-md border"
                        />
                        {errors.date && (
                            <p className="mt-2 text-sm text-red-600">
                                {errors.date}
                            </p>
                        )}
                    </CardContent>
                </Card>

                {suggestion && (
                    <div className="rounded-lg border border-yellow-300 bg-yellow-50 p-4 text-sm text-yellow-900 lg:col-span-2">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <span>
                                Você já tem agendamento nesta semana em{' '}
                                <strong>{suggestion.label}</strong>. Quer juntar
                                os serviços nessa data?
                            </span>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => {
                                    setDate(
                                        new Date(suggestion.date + 'T12:00:00'),
                                    );
                                    setSuggestion(null);
                                }}
                            >
                                Usar {suggestion.label}
                            </Button>
                        </div>
                    </div>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>2. Escolha o horário</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {!date && (
                            <p className="text-sm text-muted-foreground">
                                Selecione uma data primeiro.
                            </p>
                        )}
                        {date && loadingSlots && (
                            <p className="text-sm text-muted-foreground">
                                Carregando horários…
                            </p>
                        )}
                        {date && !loadingSlots && slots.length === 0 && (
                            <p className="text-sm text-muted-foreground">
                                Sem horários disponíveis. Tente outra data.
                            </p>
                        )}
                        {date && !loadingSlots && slots.length > 0 && (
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
                        <CardTitle>3. Escolha os serviços</CardTitle>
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
                        {errors.service_ids && (
                            <p className="text-sm text-red-600">
                                {errors.service_ids}
                            </p>
                        )}
                    </CardContent>
                </Card>

                {selectedServices.length > 0 && (
                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>Resumo</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-1 text-sm">
                            {is_admin && data.client_id && (
                                <p>
                                    <strong>Cliente:</strong>{' '}
                                    {
                                        clients.find(
                                            (c) =>
                                                c.id.toString() ===
                                                data.client_id,
                                        )?.name
                                    }
                                </p>
                            )}
                            {date && time && (
                                <p>
                                    <strong>Quando:</strong>{' '}
                                    {date.toLocaleDateString('pt-BR')} às {time}
                                </p>
                            )}
                            <p>
                                <strong>Serviços:</strong>{' '}
                                {selectedServices.map((s) => s.name).join(', ')}
                            </p>
                            <p>
                                <strong>Duração total:</strong> {totalDuration}{' '}
                                minutos
                            </p>
                            <p>
                                <strong>Total:</strong> R${' '}
                                {(totalCents / 100)
                                    .toFixed(2)
                                    .replace('.', ',')}
                            </p>
                        </CardContent>
                    </Card>
                )}

                <div className="flex justify-end lg:col-span-2">
                    <Button type="submit" disabled={isSubmitDisabled}>
                        {processing ? 'Salvando…' : 'Confirmar agendamento'}
                    </Button>
                </div>
            </form>
        </div>
    );
}
