<?php

namespace App\Http\Controllers\Client;

use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StoreAppointmentRequest;
use App\Http\Requests\Client\UpdateAppointmentRequest;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Service;
use App\Models\User;
use App\Services\AppointmentScheduler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Inertia\Inertia;
use Inertia\Response;

class AppointmentController extends Controller
{
    public function __construct(private AppointmentScheduler $scheduler) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:pending,confirmed,completed,cancelled,no_show'],
            'client' => ['nullable', 'string', 'max:100'],
        ]);

        $appointments = Appointment::query()
            ->with(['items.service', 'client'])
            ->when(! $isAdmin, fn ($q) => $q->where('user_id', $user->id))
            ->when($isAdmin && ($validated['client'] ?? null), fn ($q, $c) => $q->whereHas('client', fn ($cq) => $cq->where('name', 'like', "%{$validated['client']}%"))
            )
            ->when($validated['from'] ?? null, fn ($q, $from) => $q->whereDate('scheduled_at', '>=', $from))
            ->when($validated['to'] ?? null, fn ($q, $to) => $q->whereDate('scheduled_at', '<=', $to))
            ->when($validated['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->orderByDesc('scheduled_at')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('appointments/index', [
            'appointments' => $appointments->through(fn ($a) => $this->present($a)),
            'filters' => [
                'from' => $validated['from'] ?? '',
                'to' => $validated['to'] ?? '',
                'status' => $validated['status'] ?? '',
                'client' => $validated['client'] ?? '',
            ],
            'is_admin' => $isAdmin,
        ]);
    }

    public function create(Request $request): Response
    {
        $isAdmin = $request->user()->isAdmin();

        return Inertia::render('appointments/create', [
            'availableDates' => $this->scheduler->availableDates(60),
            'services' => Service::active()->orderBy('name')->get(),
            'slotsEndpoint' => route('appointments.slots'),
            'suggestEndpoint' => route('appointments.suggest'),
            'is_admin' => $isAdmin,
            'clients' => $isAdmin ? User::where('role', 'client')->orderBy('name')->get(['id', 'name']) : [],
        ]);
    }

    public function store(StoreAppointmentRequest $request): RedirectResponse
    {
        $scheduledAt = Date::createFromFormat('Y-m-d H:i', "{$request->date} {$request->time}");

        /** @var User $client */
        $client = $request->user()->isAdmin()
            ? User::findOrFail($request->client_id)
            : $request->user();

        try {
            $appointment = $this->scheduler->createSafely(
                $client,
                $request->service_ids,
                $scheduledAt,
                $request->user(), // createdBy
            );
        } catch (SlotUnavailableException $e) {
            return back()->withErrors(['time' => $e->getMessage()])->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Agendamento criado!']);

        return redirect()->route('appointments.show', $appointment);
    }

    public function show(Appointment $appointment): Response
    {
        $this->authorize('view', $appointment);

        $appointment->load(['items.service', 'client', 'createdBy', 'confirmedBy']);

        return Inertia::render('appointments/show', [
            'appointment' => $this->present($appointment),
        ]);
    }

    public function edit(Appointment $appointment): Response
    {
        $this->authorize('update', $appointment);

        $appointment->load(['items.service']);

        return Inertia::render('appointments/edit', [
            'appointment' => $this->present($appointment),
            'availableDates' => $this->scheduler->availableDates(60),
            'services' => Service::active()->orderBy('name')->get(),
            'slotsEndpoint' => route('appointments.slots'),
            'suggestEndpoint' => route('appointments.suggest'),
        ]);
    }

    public function update(UpdateAppointmentRequest $request, Appointment $appointment): RedirectResponse
    {
        $this->authorize('update', $appointment);

        $scheduledAt = Date::createFromFormat('Y-m-d H:i', "{$request->date} {$request->time}");

        try {
            $this->scheduler->reschedule(
                $appointment,
                $scheduledAt,
                $request->user(),
                $request->service_ids,
            );
        } catch (SlotUnavailableException $e) {
            return back()->withErrors(['time' => $e->getMessage()])->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Agendamento atualizado!']);

        return redirect()->route('appointments.show', $appointment);
    }

    public function cancel(Appointment $appointment): RedirectResponse
    {
        $this->authorize('cancel', $appointment);

        try {
            $this->scheduler->cancel($appointment, request()->user());
        } catch (SlotUnavailableException $e) {
            return back()->withErrors(['cancel' => $e->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Agendamento cancelado.']);

        return redirect()->route('appointments.show', $appointment);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Appointment $appointment): array
    {
        $appointment->loadMissing(['items.service', 'client', 'confirmedBy']);

        return [
            'id' => $appointment->id,
            'scheduled_at' => $appointment->scheduled_at->toIso8601String(),
            'scheduled_at_label' => $appointment->scheduled_at->format('d/m/Y \à\s H:i'),
            'status' => $appointment->status->value,
            'status_label' => $appointment->status->label(),
            'total_duration_minutes' => $appointment->total_duration_minutes,
            'total_cents' => $appointment->total_cents,
            'total_formatted' => 'R$ '.number_format($appointment->total_cents / 100, 2, ',', '.'),
            'notes' => $appointment->notes,
            'confirmed_at' => $appointment->confirmed_at?->toIso8601String(),
            'confirmed_at_label' => $appointment->confirmed_at?->format('d/m/Y H:i'),
            'confirmed_by_name' => $appointment->confirmedBy?->name,
            'client_name' => $appointment->client?->name,
            'can_change' => request()->user()?->can('update', $appointment) ?? false,
            'can_cancel' => request()->user()?->can('cancel', $appointment) ?? false,
            'can_confirm' => request()->user()?->can('confirm', $appointment) ?? false,
            'can_reopen' => request()->user()?->can('reopen', $appointment) ?? false,
            'can_update_item_status' => request()->user()?->can('updateItemStatus', $appointment) ?? false,
            'items' => $appointment->items->map(fn (AppointmentService $item) => [
                'id' => $item->id,
                'service_name' => $item->service->name,
                'duration_minutes' => $item->duration_minutes_at_booking,
                'price_cents' => $item->price_cents_at_booking,
                'price_formatted' => 'R$ '.number_format($item->price_cents_at_booking / 100, 2, ',', '.'),
                'status' => $item->status->value,
                'status_label' => $item->status->label(),
            ])->all(),
        ];
    }

    public function suggest(Request $request): JsonResponse
    {
        $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'exclude_appointment_id' => ['nullable', 'integer', 'exists:appointments,id'],
        ]);

        $date = Date::createFromFormat('Y-m-d', $request->input('date'))->startOfDay();

        $suggested = $this->scheduler->suggestMergeDate(
            $request->user(),
            $date,
            $request->input('exclude_appointment_id'),
        );

        return response()->json([
            'suggested_date' => $suggested?->toDateString(),
            'suggested_date_label' => $suggested?->format('d/m/Y'),
        ]);
    }
}
