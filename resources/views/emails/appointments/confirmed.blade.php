<x-mail::message>
    # Agendamento Confirmado!

    Olá, {{ $clientName }}.

    Seu agendamento foi **confirmado**.

    **Data/Hora:** {{ $appointment->scheduled_at->format('d/m/Y \à\s H:i') }}
    **Serviços:**
    @foreach($appointment->items as $item)
        - {{ $item->service->name }}
    @endforeach

    <x-mail::button :url="route('appointments.show', $appointment)">
        Ver meu agendamento
    </x-mail::button>

    Estamos ansiosos para cuidar das suas madeixas!<br>
    Cabeleleila Leila
</x-mail::message>
