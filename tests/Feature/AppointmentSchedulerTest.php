<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\ServiceStatus;
use App\Exceptions\SlotUnavailableException;
use App\Models\Service;
use App\Models\User;
use App\Services\AppointmentScheduler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

class AppointmentSchedulerTest extends TestCase
{
    use RefreshDatabase;

    private AppointmentScheduler $scheduler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->scheduler = app(AppointmentScheduler::class);
    }

    public function test_creates_appointment_with_correct_totals(): void
    {
        $client = User::factory()->create();
        $a = Service::factory()->create(['duration_minutes' => 60, 'price_cents' => 8000]);
        $b = Service::factory()->create(['duration_minutes' => 30, 'price_cents' => 4000]);

        $at = now()->addDays(3)->setTime(10, 0);
        $appointment = $this->scheduler->createSafely($client, [$a->id, $b->id], $at);

        $this->assertSame(90, $appointment->total_duration_minutes);
        $this->assertSame(12000, $appointment->total_cents);
        $this->assertSame(AppointmentStatus::Pending, $appointment->status);
        $this->assertCount(2, $appointment->items);
        $this->assertSame(ServiceStatus::Pending, $appointment->items[0]->status);
    }

    public function test_rejects_inactive_service(): void
    {
        $client = User::factory()->create();
        $s = Service::factory()->inactive()->create();

        $this->expectException(\InvalidArgumentException::class);
        $this->scheduler->createSafely($client, [$s->id], now()->addDays(3));
    }

    public function test_blocks_overlapping_appointment(): void
    {
        $client = User::factory()->create();
        $s = Service::factory()->create(['duration_minutes' => 90]);

        $at = now()->addDays(3)->setTime(10, 0);
        $this->scheduler->createSafely($client, [$s->id], $at);

        $this->expectException(SlotUnavailableException::class);
        $this->scheduler->createSafely(User::factory()->create(), [$s->id], $at->copy()->setTime(11, 0));
    }

    public function test_client_can_change_3_days_before(): void
    {
        $client = User::factory()->create();
        $s = Service::factory()->create();
        $at = now()->addDays(3);

        $a = $this->scheduler->createSafely($client, [$s->id], $at);

        $this->assertTrue($this->scheduler->canBeChangedByClient($a));
    }

    public function test_client_cannot_change_less_than_2_days_before(): void
    {
        $client = User::factory()->create();
        $s = Service::factory()->create();
        $at = now()->addHours(30);

        $a = $this->scheduler->createSafely($client, [$s->id], $at);

        $this->assertFalse($this->scheduler->canBeChangedByClient($a));
    }

    public function test_admin_can_change_less_than_2_days_before(): void
    {
        $client = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $s = Service::factory()->create();
        $at = now()->addHours(30);

        $a = $this->scheduler->createSafely($client, [$s->id], $at);

        $this->assertTrue($this->scheduler->canBeChangedByAdmin($a));
    }

    public function test_cannot_change_completed_appointment(): void
    {
        $client = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $s = Service::factory()->create();
        $a = $this->scheduler->createSafely($client, [$s->id], now()->addDays(5));

        $a->update(['status' => AppointmentStatus::Completed]);

        $this->assertFalse($this->scheduler->canBeChangedByClient($a->fresh()));
        $this->assertFalse($this->scheduler->canBeChangedByAdmin($a->fresh()));
    }

    public function test_available_slots_respects_business_hours_and_bookings(): void
    {
        // 2026-12-14 é uma segunda-feira
        $date = Date::parse('2026-12-14');
        $client = User::factory()->create();
        $s = Service::factory()->create(['duration_minutes' => 60]);

        // Sem booking: primeiro slot às 09:00
        $slots = $this->scheduler->availableSlots($date);
        $this->assertSame('09:00', $slots[0]['time']);
        $this->assertTrue($slots[0]['available']);

        // Agenda às 09:00
        $this->scheduler->createSafely($client, [$s->id], $date->copy()->setTime(9, 0));

        $slots = $this->scheduler->availableSlots($date);
        $this->assertFalse($slots[0]['available']); // 09:00 bloqueado
        $this->assertFalse($slots[1]['available']); // 09:30 bloqueado (dentro dos 60min)
        $this->assertTrue($slots[2]['available']);  // 10:00 livre
    }
}
