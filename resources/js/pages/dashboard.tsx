import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { CalendarPlus, CalendarDays } from 'lucide-react';
import {
    create as appointmentsCreate,
    index as appointmentsIndex,
} from '@/actions/App/Http/Controllers/Client/AppointmentController';

export default function Dashboard() {
    return (
        <div className="mt-5 mr-5">
            <Head title="Bem-vindo" />

            <div className="flex h-[75vh] flex-col items-center justify-center px-4 text-center">
                {/* Ícone grande e amigável */}
                <div className="mb-8 rounded-full bg-primary/10 p-8">
                    <CalendarPlus
                        className="h-24 w-24 text-primary"
                        strokeWidth={1.5}
                    />
                </div>

                <h1 className="mb-4 text-3xl font-bold md:text-4xl">
                    Pronto para renovar o visual?
                </h1>
                <p className="mb-10 max-w-lg text-lg text-muted-foreground">
                    Agende seus cortes, escovas e cuidados com apenas alguns
                    cliques. Escolha o melhor dia e horário para você.
                </p>

                <div className="flex w-full flex-col gap-4 sm:w-auto sm:flex-row">
                    <Link
                        href={appointmentsCreate().url}
                        className="w-full sm:w-auto"
                    >
                        <Button size="lg" className="h-14 w-full px-8 text-lg">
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
                            className="h-14 w-full px-8 text-lg"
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
