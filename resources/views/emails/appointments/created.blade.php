<x-mail::message>
    # Olá, {{ $clientName }}!

    Recebemos o seu agendamento no **Cabeleleila Leila**.

    **Data/Hora:** {{ $appointment->scheduled_at->format('d/m/Y \à\s H:i') }}
    **Serviços:**
    @foreach ($appointment->items as $item)
        - {{ $item->service->name }} ({{ $item->duration_minutes_at_booking }} min)
    @endforeach

    **Total:** R$ {{ number_format($appointment->total_cents / 100, 2, ',', '.') }}
    **Status:** {{ $appointment->status->label() }}

    <x-mail::button :url="route('appointments.show', $appointment)">
        Ver meu agendamento
    </x-mail::button>

    Quaisquer alterações podem ser feitas até 2 dias antes da data agendada.

    Obrigado,<br>
    Cabeleleila Leila
</x-mail::message>
