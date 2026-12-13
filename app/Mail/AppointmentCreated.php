<?php

namespace App\Mail;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AppointmentCreated extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Appointment $appointment) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Agendamento recebido - Cabeleleila Leila',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.appointments.created',
            with: [
                'appointment' => $this->appointment,
                'clientName' => $this->appointment->client->name,
            ],
        );
    }
}
