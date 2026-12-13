<?php

namespace Tests\Feature\Admin;

use App\Enums\AppointmentStatus;
use App\Models\Service;
use App\Models\User;
use App\Services\AppointmentScheduler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_calculates_metrics_correctly(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        $service = Service::factory()->create(['price_cents' => 10000, 'duration_minutes' => 60]);

        $scheduler = app(AppointmentScheduler::class);

        // Cria agendamentos na semana atual
        $monday = now()->startOfWeek()->addHours(10);

        // 1 Pending
        $scheduler->createSafely($client, [$service->id], $monday);

        // 1 Confirmed
        $a2 = $scheduler->createSafely($client, [$service->id], $monday->copy()->addHours(2));
        $a2->update(['status' => AppointmentStatus::Confirmed]);

        // 1 Completed
        $a3 = $scheduler->createSafely($client, [$service->id], $monday->copy()->addHours(4));
        $a3->update(['status' => AppointmentStatus::Completed]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('admin/dashboard')
            ->where('summary.total_appointments', 3)
            ->where('summary.revenue_expected_cents', 20000)
            ->where('summary.revenue_realized_cents', 10000)
            ->where('summary.occupancy_percent', 5.6) // 3 agendamentos de 60 min / total na semana
            ->has('daily', 7)
            ->has('topServices', 1)
        );
    }
}
