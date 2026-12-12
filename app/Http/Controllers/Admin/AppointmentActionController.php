<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ServiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Services\AppointmentScheduler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AppointmentActionController extends Controller
{
    public function __construct(private AppointmentScheduler $scheduler) {}

    public function confirm(Appointment $appointment): RedirectResponse
    {
        $this->authorize('confirm', $appointment);

        $this->scheduler->confirm($appointment, request()->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Agendamento confirmado.']);

        return back();
    }

    public function updateItemStatus(Request $request, Appointment $appointment, AppointmentService $item): RedirectResponse
    {
        $this->authorize('updateItemStatus', $appointment);

        abort_unless($item->appointment_id === $appointment->id, 404);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(ServiceStatus::class)],
        ]);

        try {
            $this->scheduler->updateItemStatus(
                $item,
                ServiceStatus::from($validated['status']),
                $request->user(),
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Status atualizado.']);

        return back();
    }
}
