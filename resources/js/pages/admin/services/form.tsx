import { Head, Link, useForm } from "@inertiajs/react";
import { useState } from "react";
import AppLayout from "@/layouts/app-layout";
import type { Service } from "@/types/service";
import {
    index as servicesIndex,
    update as servicesUpdate,
    store as servicesStore,
} from "@/actions/App/Http/Controllers/Admin/ServiceController";

type Props = { service: Service | null };

export default function ServiceForm({ service }: Props) {
    const isEdit = !!service;
    const { data, setData, post, put, processing, errors } = useForm({
        name: service?.name ?? "",
        description: service?.description ?? "",
        duration_minutes: service?.duration_minutes ?? 60,
        price_cents: service?.price_cents ?? 0,
        active: service?.active ?? true,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (isEdit) {
            put(servicesUpdate(service!.id).url);
        } else {
            post(servicesStore().url);
        }
    };

    return (
        <div className="ml-4">
            <Head title={isEdit ? "Editar serviço" : "Novo serviço"} />

            <h1 className="text-2xl font-semibold mb-6">
                {isEdit ? "Editar serviço" : "Novo serviço"}
            </h1>

            <form onSubmit={submit} className="max-w-2xl space-y-4">
                <Field label="Nome" error={errors.name}>
                    <input
                        type="text"
                        value={data.name}
                        onChange={(e) => setData("name", e.target.value)}
                        className="w-full rounded-md border px-3 py-2"
                        maxLength={100}
                    />
                </Field>

                <Field label="Descrição (opcional)" error={errors.description}>
                    <textarea
                        value={data.description}
                        onChange={(e) => setData("description", e.target.value)}
                        className="w-full rounded-md border px-3 py-2"
                        rows={3}
                        maxLength={1000}
                    />
                </Field>

                <Field
                    label="Duração (minutos)"
                    error={errors.duration_minutes}
                >
                    <input
                        type="number"
                        step={15}
                        min={15}
                        max={480}
                        value={data.duration_minutes}
                        onChange={(e) =>
                            setData(
                                "duration_minutes",
                                parseInt(e.target.value || "0"),
                            )
                        }
                        className="w-full rounded-md border px-3 py-2"
                    />
                </Field>

                <Field label="Preço" error={errors.price_cents}>
                    <PriceInput
                        value={data.price_cents}
                        onChange={(cents) => setData("price_cents", cents)}
                    />
                </Field>

                <Field label="" error={errors.active}>
                    <label className="flex items-center gap-2">
                        <input
                            type="checkbox"
                            checked={data.active}
                            onChange={(e) =>
                                setData("active", e.target.checked)
                            }
                        />
                        <span>Serviço ativo (aparece para os clientes)</span>
                    </label>
                </Field>

                <div className="flex gap-3 pt-4">
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-md bg-primary px-4 py-2 text-primary-foreground disabled:opacity-50"
                    >
                        {isEdit ? "Salvar" : "Criar"}
                    </button>
                    <Link
                        href={servicesIndex()}
                        className="rounded-md border px-4 py-2 hover:bg-muted"
                    >
                        Cancelar
                    </Link>
                </div>
            </form>
        </div>
    );
}

function Field({
    label,
    error,
    children,
}: {
    label: string;
    error?: string;
    children: React.ReactNode;
}) {
    return (
        <div>
            {label && (
                <label className="block text-sm font-medium mb-1">
                    {label}
                </label>
            )}
            {children}
            {error && <p className="text-sm text-red-600 mt-1">{error}</p>}
        </div>
    );
}

function PriceInput({
    value,
    onChange,
}: {
    value: number;
    onChange: (cents: number) => void;
}) {
    const [display, setDisplay] = useState(
        value > 0 ? (value / 100).toFixed(2).replace(".", ",") : "",
    );

    return (
        <div className="relative">
            <span className="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground pointer-events-none">
                R$
            </span>
            <input
                type="text"
                inputMode="decimal"
                value={display}
                onChange={(e) => {
                    const raw = e.target.value;
                    setDisplay(raw);
                    const clean = raw.replace(/[^\d,]/g, "").replace(",", ".");
                    const cents = Math.round(parseFloat(clean || "0") * 100);
                    onChange(Number.isFinite(cents) ? cents : 0);
                }}
                onBlur={() => {
                    if (display === "") return;
                    const clean = display
                        .replace(/[^\d,]/g, "")
                        .replace(",", ".");
                    const cents = Math.round(parseFloat(clean || "0") * 100);
                    setDisplay(
                        cents > 0
                            ? (cents / 100).toFixed(2).replace(".", ",")
                            : "",
                    );
                }}
                className="w-full rounded-md border pl-10 pr-3 py-2"
                placeholder="0,00"
            />
        </div>
    );
}
