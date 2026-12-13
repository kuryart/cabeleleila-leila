<x-mail::message>
    # Agendamento Cancelado

    Olá, {{ $clientName }}.

    Seu agendamento foi **cancelado**.

    **Data original:** {{ $appointment->scheduled_at->format('d/m/Y \à\s H:i') }}
    **Serviços:**
    @foreach($appointment->items as $item)
        - {{ $item->service->name }}
    @endforeach

    Esperamos te ver em breve.

    Obrigado,<br>
    Cabeleleila Leila
</x-mail::message>
