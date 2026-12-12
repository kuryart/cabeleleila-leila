<?php

namespace Tests\Feature\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\ServiceStatus;
use App\Models\Service;
use App\Models\User;
use App\Services\AppointmentScheduler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentManagementTest extends TestCase
{
    use RefreshDatabase;

    private AppointmentScheduler $scheduler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->scheduler = app(AppointmentScheduler::class);
    }

    public function test_admin_sees_all_appointments_in_index(): void
    {
        $admin = User::factory()->admin()->create();
        $clientA = User::factory()->create();
        $clientB = User::factory()->create();
        $service = Service::factory()->create();

        $this->scheduler->createSafely($clientA, [$service->id], now()->addDays(5)->setTime(10, 0));
        $this->scheduler->createSafely($clientB, [$service->id], now()->addDays(5)->setTime(14, 0));

        $response = $this->actingAs($admin)->get('/agendamentos');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('appointments/index')
            ->has('appointments.data', 2)
            ->where('is_admin', true)
        );
    }

    public function test_client_still_only_sees_own(): void
    {
        $client = User::factory()->create();
        $other = User::factory()->create();
        $service = Service::factory()->create();

        $this->scheduler->createSafely($client, [$service->id], now()->addDays(5)->setTime(10, 0));
        $this->scheduler->createSafely($other, [$service->id], now()->addDays(5)->setTime(14, 0));

        $response = $this->actingAs($client)->get('/agendamentos');

        $response->assertInertia(fn ($page) => $page
            ->has('appointments.data', 1)
            ->where('is_admin', false)
        );
    }

    public function test_admin_can_confirm_appointment(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        $service = Service::factory()->create();
        $appointment = $this->scheduler->createSafely($client, [$service->id], now()->addDays(3));

        $response = $this->actingAs($admin)->post("/admin/appointments/{$appointment->id}/confirm");

        $response->assertRedirect();
        $this->assertSame(AppointmentStatus::Confirmed, $appointment->fresh()->status);
        $this->assertNotNull($appointment->fresh()->confirmed_at);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'appointment.confirmed',
            'subject_id' => $appointment->id,
        ]);
    }

    public function test_client_cannot_confirm_appointment(): void
    {
        $client = User::factory()->create();
        $service = Service::factory()->create();
        $appointment = $this->scheduler->createSafely($client, [$service->id], now()->addDays(3));

        $response = $this->actingAs($client)->post("/admin/appointments/{$appointment->id}/confirm");

        $response->assertStatus(302); // redirect do middleware admin
        $this->assertSame(AppointmentStatus::Pending, $appointment->fresh()->status);
    }

    public function test_admin_can_update_item_status_with_valid_transition(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        $service = Service::factory()->create();
        $appointment = $this->scheduler->createSafely($client, [$service->id], now()->addDays(3));
        $item = $appointment->items->first();

        $response = $this->actingAs($admin)->patch(
            "/admin/appointments/{$appointment->id}/items/{$item->id}/status",
            ['status' => 'in_progress']
        );

        $response->assertRedirect();
        $this->assertSame(ServiceStatus::InProgress, $item->fresh()->status);
    }

    public function test_invalid_item_status_transition_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        $service = Service::factory()->create();
        $appointment = $this->scheduler->createSafely($client, [$service->id], now()->addDays(3));
        $item = $appointment->items->first();

        // pending → completed não é permitido
        $response = $this->actingAs($admin)->patch(
            "/admin/appointments/{$appointment->id}/items/{$item->id}/status",
            ['status' => 'completed']
        );

        $response->assertSessionHasErrors('status');
        $this->assertSame(ServiceStatus::Pending, $item->fresh()->status);
    }

    public function test_all_completed_items_marks_appointment_completed(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        $s1 = Service::factory()->create();
        $s2 = Service::factory()->create();
        $appointment = $this->scheduler->createSafely($client, [$s1->id, $s2->id], now()->addDays(3));

        foreach ($appointment->items as $item) {
            $item->update(['status' => ServiceStatus::Completed]);
        }
        $appointment->refreshStatusFromItems();

        $this->assertSame(AppointmentStatus::Completed, $appointment->fresh()->status);
    }
}
