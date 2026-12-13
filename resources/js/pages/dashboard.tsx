import { Head, Link } from "@inertiajs/react";
import AppLayout from "@/layouts/app-layout";
import { Button } from "@/components/ui/button";
import { CalendarPlus, CalendarDays } from "lucide-react";
import {
    create as appointmentsCreate,
    index as appointmentsIndex,
} from "@/actions/App/Http/Controllers/Client/AppointmentController";

export default function Dashboard() {
    return (
        <div className="mt-5 mr-5">
            <Head title="Bem-vindo" />

            <div className="flex h-[75vh] flex-col items-center justify-center text-center px-4">
                {/* Ícone grande e amigável */}
                <div className="bg-primary/10 p-8 rounded-full mb-8">
                    <CalendarPlus
                        className="w-24 h-24 text-primary"
                        strokeWidth={1.5}
                    />
                </div>

                <h1 className="text-3xl md:text-4xl font-bold mb-4">
                    Pronto para renovar o visual?
                </h1>
                <p className="text-lg text-muted-foreground max-w-lg mb-10">
                    Agende seus cortes, escovas e cuidados com apenas alguns
                    cliques. Escolha o melhor dia e horário para você.
                </p>

                <div className="flex flex-col sm:flex-row gap-4 w-full sm:w-auto">
                    <Link
                        href={appointmentsCreate().url}
                        className="w-full sm:w-auto"
                    >
                        <Button size="lg" className="w-full text-lg h-14 px-8">
                            Agendar agora
                        </Button>
                    </Link>
                    <Link
                        href={appointmentsIndex().url}
                        className="w-full sm:w-auto"
                    >
                        <Button
                            size="lg"
                            variant="outline"
                            className="w-full text-lg h-14 px-8"
                        >
                            <CalendarDays className="mr-2 h-5 w-5" />
                            Meus agendamentos
                        </Button>
                    </Link>
                </div>
            </div>
        </div>
    );
}
