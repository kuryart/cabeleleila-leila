<?php

namespace Tests\Feature\Client;

use App\Enums\AppointmentStatus;
use App\Models\Service;
use App\Models\User;
use App\Services\AppointmentScheduler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AppointmentHistoryTest extends TestCase
{
    use RefreshDatabase;

    private AppointmentScheduler $scheduler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->scheduler = app(AppointmentScheduler::class);
    }

    public function test_client_only_sees_own_appointments(): void
    {
        $clientA = User::factory()->create();
        $clientB = User::factory()->create();
        $service = Service::factory()->create();

        $mine = $this->scheduler->createSafely($clientA, [$service->id], now()->addDays(3)->setTime(10, 0));
        $theirs = $this->scheduler->createSafely($clientB, [$service->id], now()->addDays(3)->setTime(14, 0));

        $response = $this->actingAs($clientA)->get('/agendamentos');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component('appointments/index'));

        // Extrai exatamente o que o Inertia entrega ao React (data-page JSON)
        $page = $response->viewData('page');
        $ids = collect($page['props']['appointments']['data'])->pluck('id')->all();

        $this->assertContains($mine->id, $ids, 'Meu agendamento deveria aparecer.');
        $this->assertNotContains($theirs->id, $ids, 'Agendamento de OUTRO cliente vazou para a listagem.');
        $this->assertCount(1, $ids, 'Deveria haver apenas 1 agendamento na lista.');
    }

    public function test_filters_by_date_range(): void
    {
        $client  = User::factory()->create();
        $service = Service::factory()->create();

        $inside  = $this->scheduler->createSafely($client, [$service->id], now()->addDays(5)->setTime(10, 0));
        $outside = $this->scheduler->createSafely($client, [$service->id], now()->addDays(45)->setTime(10, 0));

        $from = now()->addDays(3)->toDateString();
        $to   = now()->addDays(7)->toDateString();

        $response = $this->actingAs($client)->get("/agendamentos?from={$from}&to={$to}");

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component('appointments/index'));

        $ids = collect($response->viewData('page')['props']['appointments']['data'])->pluck('id')->all();

        $this->assertContains($inside->id, $ids);
        $this->assertNotContains($outside->id, $ids, 'Agendamento fora do período não deveria aparecer.');
    }

    public function test_filters_by_status(): void
    {
        $client  = User::factory()->create();
        $service = Service::factory()->create();

        $pending   = $this->scheduler->createSafely($client, [$service->id], now()->addDays(5)->setTime(10, 0));
        $confirmed = $this->scheduler->createSafely($client, [$service->id], now()->addDays(5)->setTime(14, 0));
        $confirmed->update(['status' => \App\Enums\AppointmentStatus::Confirmed]);

        $response = $this->actingAs($client)->get('/agendamentos?status=confirmed');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component('appointments/index'));

        $ids = collect($response->viewData('page')['props']['appointments']['data'])->pluck('id')->all();

        $this->assertContains($confirmed->id, $ids);
        $this->assertNotContains($pending->id, $ids, 'Agendamento pending não deveria aparecer com filtro confirmed.');
    }

    public function test_pagination_preserves_filters(): void
    {
        $client = User::factory()->create();
        $service = Service::factory()->create();

        // Cria 20 agendamentos para forçar 2 páginas (15 por página)
        for ($i = 0; $i < 20; $i++) {
            $this->scheduler->createSafely(
                $client,
                [$service->id],
                now()->addDays(3)->setTime(8, 0)->addHours($i)
            );
        }

        $from = now()->toDateString();
        $to = now()->addDays(7)->toDateString();

        $response = $this->actingAs($client)->get("/agendamentos?from={$from}&to={$to}");

        $response->assertOk();
        $response->assertSee("from={$from}", false);
        $response->assertSee("to={$to}", false);
    }

    public function test_invalid_status_returns_validation_error(): void
    {
        $client = User::factory()->create();

        $response = $this->actingAs($client)->get('/agendamentos?status=invalid');

        $response->assertSessionHasErrors('status');
    }
}
