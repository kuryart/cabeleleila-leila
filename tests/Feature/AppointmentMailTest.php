<?php

namespace Tests\Feature;

use App\Mail\AppointmentCancelled;
use App\Mail\AppointmentConfirmed;
use App\Mail\AppointmentCreated;
use App\Mail\AppointmentRescheduled;
use App\Models\Service;
use App\Models\User;
use App\Services\AppointmentScheduler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AppointmentMailTest extends TestCase
{
    use RefreshDatabase;

    private AppointmentScheduler $scheduler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->scheduler = app(AppointmentScheduler::class);
    }

    public function test_email_is_sent_when_appointment_is_created(): void
    {
        Mail::fake();

        $client = User::factory()->create();
        $service = Service::factory()->create();

        $this->scheduler->createSafely($client, [$service->id], now()->addDays(3)->setTime(10, 0));

        Mail::assertQueued(AppointmentCreated::class, function ($mail) use ($client) {
            return $mail->hasTo($client->email);
        });
    }

    public function test_email_is_sent_when_appointment_is_confirmed(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        $service = Service::factory()->create();
        $appointment = $this->scheduler->createSafely($client, [$service->id], now()->addDays(3)->setTime(10, 0));

        $this->scheduler->confirm($appointment, $admin);

        Mail::assertQueued(AppointmentConfirmed::class, function ($mail) use ($client) {
            return $mail->hasTo($client->email);
        });
    }

    public function test_email_is_sent_when_appointment_is_rescheduled(): void
    {
        Mail::fake();

        $client = User::factory()->create();
        $service = Service::factory()->create();
        $appointment = $this->scheduler->createSafely($client, [$service->id], now()->addDays(3)->setTime(10, 0));

        $this->scheduler->reschedule($appointment, now()->addDays(4)->setTime(14, 0), $client);

        Mail::assertQueued(AppointmentRescheduled::class, function ($mail) use ($client) {
            return $mail->hasTo($client->email);
        });
    }

    public function test_email_is_sent_when_appointment_is_cancelled(): void
    {
        Mail::fake();

        $client = User::factory()->create();
        $service = Service::factory()->create();
        $appointment = $this->scheduler->createSafely($client, [$service->id], now()->addDays(3)->setTime(10, 0));

        $this->scheduler->cancel($appointment, $client);

        Mail::assertQueued(AppointmentCancelled::class, function ($mail) use ($client) {
            return $mail->hasTo($client->email);
        });
    }
}
