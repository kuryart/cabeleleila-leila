import { useState } from "react";
import AppLayout from "@/layouts/app-layout";
import type { Service, Paginated } from "@/types/service";
import { Head, Link, router } from "@inertiajs/react";
import {
    index as servicesIndex,
    create as servicesCreate,
    edit as servicesEdit,
    toggleActive as servicesToggle,
} from "@/actions/App/Http/Controllers/Admin/ServiceController";

type Props = {
    services: Paginated<Service>;
    filters: { q: string; active: string };
};

export default function ServicesIndex({ services, filters }: Props) {
    const [q, setQ] = useState(filters.q);
    const [active, setActive] = useState(filters.active ?? "");

    const applyFilters = () => {
        router.get(
            servicesIndex(),
            { q, active },
            { preserveState: true, replace: true },
        );
    };

    const toggle = (id: number) => {
        router.post(servicesToggle(id), {}, { preserveScroll: true });
    };

    return (
        <>
            <Head title="Serviços" />

            <div className="flex items-center justify-between mb-6">
                <h1 className="text-2xl font-semibold ml-2">Serviços</h1>
                <Link
                    href={servicesCreate()}
                    className="rounded-md bg-primary px-4 py-2 text-primary-foreground hover:opacity-90"
                >
                    Novo serviço
                </Link>
            </div>

            <div className="flex gap-2 mb-4">
                <input
                    type="text"
                    value={q}
                    onChange={(e) => setQ(e.target.value)}
                    onKeyDown={(e) => e.key === "Enter" && applyFilters()}
                    placeholder="Buscar por nome…"
                    className="w-64 rounded-md border px-3 py-2"
                />
                <select
                    value={active}
                    onChange={(e) => setActive(e.target.value)}
                    className="rounded-md border px-3 py-2"
                >
                    <option value="">Todos</option>
                    <option value="1">Ativos</option>
                    <option value="0">Inativos</option>
                </select>
                <button
                    onClick={applyFilters}
                    className="rounded-md border px-4 py-2 hover:bg-muted"
                >
                    Filtrar
                </button>
            </div>

            <div className="overflow-x-auto rounded-lg border">
                <table className="w-full text-sm">
                    <thead className="bg-muted">
                        <tr>
                            <th className="px-4 py-3 text-left">Nome</th>
                            <th className="px-4 py-3 text-left">Duração</th>
                            <th className="px-4 py-3 text-left">Preço</th>
                            <th className="px-4 py-3 text-left">Status</th>
                            <th className="px-4 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        {services.data.length === 0 && (
                            <tr>
                                <td
                                    colSpan={5}
                                    className="px-4 py-8 text-center text-muted-foreground"
                                >
                                    Nenhum serviço encontrado.
                                </td>
                            </tr>
                        )}
                        {services.data.map((s) => (
                            <tr key={s.id} className="border-t">
                                <td className="px-4 py-3 font-medium">
                                    {s.name}
                                </td>
                                <td className="px-4 py-3">
                                    {s.duration_minutes} min
                                </td>
                                <td className="px-4 py-3">
                                    {s.price_formatted}
                                </td>
                                <td className="px-4 py-3">
                                    <span
                                        className={`rounded-full px-2 py-1 text-xs ${s.active ? "bg-green-100 text-green-800" : "bg-gray-100 text-gray-600"}`}
                                    >
                                        {s.active ? "Ativo" : "Inativo"}
                                    </span>
                                </td>
                                <td className="px-4 py-3 text-right">
                                    <Link
                                        href={servicesEdit(s.id)}
                                        className="mr-3 text-primary hover:underline"
                                    >
                                        Editar
                                    </Link>
                                    <button
                                        onClick={() => toggle(s.id)}
                                        className="text-primary hover:underline"
                                    >
                                        {s.active ? "Desativar" : "Ativar"}
                                    </button>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <Pagination pagination={services} />
        </>
    );
}

function Pagination({ pagination }: { pagination: Paginated<unknown> }) {
    if (pagination.last_page <= 1) return null;
    return (
        <div className="flex gap-2 mt-4">
            {pagination.links.map((link, i) => (
                <Link
                    key={i}
                    href={link.url ?? "#"}
                    preserveState
                    className={`rounded border px-3 py-1 text-sm ${link.active ? "bg-primary text-primary-foreground" : "hover:bg-muted"} ${!link.url ? "opacity-50 pointer-events-none" : ""}`}
                    dangerouslySetInnerHTML={{ __html: link.label }}
                />
            ))}
        </div>
    );
}
