<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Service;
use App\Models\User;
use App\Services\AppointmentScheduler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentSchedulerSuggestTest extends TestCase
{
    use RefreshDatabase;

    private AppointmentScheduler $scheduler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->scheduler = app(AppointmentScheduler::class);
    }

    public function test_suggests_first_appointment_of_same_week(): void
    {
        $client = User::factory()->create();
        $service = Service::factory()->create();

        $monday = now()->startOfWeek()->addWeek()->setTime(10, 0);
        $thursday = $monday->copy()->addDays(3)->setTime(14, 0);

        $this->scheduler->createSafely($client, [$service->id], $monday);

        $suggestion = $this->scheduler->suggestMergeDate($client, $thursday);

        $this->assertNotNull($suggestion);
        $this->assertTrue($suggestion->isSameDay($monday));
    }

    public function test_returns_null_when_client_has_no_appointment_in_week(): void
    {
        $client = User::factory()->create();
        $proposed = now()->startOfWeek()->addWeek()->addDays(2);

        $this->assertNull($this->scheduler->suggestMergeDate($client, $proposed));
    }

    public function test_returns_null_when_proposed_date_is_the_first(): void
    {
        $client = User::factory()->create();
        $service = Service::factory()->create();

        $monday = now()->startOfWeek()->addWeek()->setTime(10, 0);
        $this->scheduler->createSafely($client, [$service->id], $monday);

        $this->assertNull($this->scheduler->suggestMergeDate($client, $monday));
    }

    public function test_ignores_appointments_in_other_weeks(): void
    {
        $client = User::factory()->create();
        $service = Service::factory()->create();

        $nextWeekMonday = now()->startOfWeek()->addWeek()->setTime(10, 0);
        $this->scheduler->createSafely($client, [$service->id], $nextWeekMonday);

        $twoWeeksLater = now()->startOfWeek()->addWeeks(2)->addDays(2);

        $this->assertNull($this->scheduler->suggestMergeDate($client, $twoWeeksLater));
    }

    public function test_returns_first_of_multiple_appointments(): void
    {
        $client = User::factory()->create();
        $service = Service::factory()->create();

        $monday = now()->startOfWeek()->addWeek()->setTime(10, 0);
        $wednesday = $monday->copy()->addDays(2)->setTime(14, 0);
        $friday = $monday->copy()->addDays(4)->setTime(10, 0);

        $this->scheduler->createSafely($client, [$service->id], $monday);
        $this->scheduler->createSafely($client, [$service->id], $wednesday);

        $suggestion = $this->scheduler->suggestMergeDate($client, $friday);

        $this->assertNotNull($suggestion);
        $this->assertTrue($suggestion->isSameDay($monday));
    }

    public function test_ignores_cancelled_appointments(): void
    {
        $client = User::factory()->create();
        $service = Service::factory()->create();

        $monday = now()->startOfWeek()->addWeek()->setTime(10, 0);
        $a = $this->scheduler->createSafely($client, [$service->id], $monday);
        $a->update(['status' => AppointmentStatus::Cancelled]);

        $this->assertNull(
            $this->scheduler->suggestMergeDate($client, $monday->copy()->addDays(3))
        );
    }

    public function test_excludes_given_appointment_id(): void
    {
        $client = User::factory()->create();
        $service = Service::factory()->create();

        $monday = now()->startOfWeek()->addWeek()->setTime(10, 0);
        $a = $this->scheduler->createSafely($client, [$service->id], $monday);

        $this->assertNull(
            $this->scheduler->suggestMergeDate($client, $monday->copy()->addDays(3), $a->id)
        );
    }

    public function test_suggest_endpoint_returns_suggestion(): void
    {
        $client = User::factory()->create();
        $service = Service::factory()->create();

        $monday = now()->startOfWeek()->addWeek()->setTime(10, 0);
        $this->scheduler->createSafely($client, [$service->id], $monday);

        $thursday = $monday->copy()->addDays(3);

        $response = $this->actingAs($client)
            ->getJson('/agendar/sugestao?date='.$thursday->toDateString());

        $response->assertOk();
        $response->assertJson([
            'suggested_date' => $monday->toDateString(),
        ]);
    }
}
