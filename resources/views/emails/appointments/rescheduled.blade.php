<x-mail::message>
    # Agendamento Alterado

    Olá, {{ $clientName }}.

    Seu agendamento no Cabeleleila Leila mudou.

    **Nova Data/Hora:** {{ $appointment->scheduled_at->format('d/m/Y \à\s H:i') }}
    **Serviços:**
    @foreach ($appointment->items as $item)
        - {{ $item->service->name }}
    @endforeach

    <x-mail::button :url="route('appointments.show', $appointment)">
        Ver meu agendamento
    </x-mail::button>

    Obrigado,<br>
    Cabeleleila Leila
</x-mail::message>
