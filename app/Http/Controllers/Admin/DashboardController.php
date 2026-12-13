<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $weekOffset = (int) $request->input('week', 0);
        $startOfWeek = Date::now()->startOfWeek()->addWeeks($weekOffset)->startOfDay();
        $endOfWeek = $startOfWeek->copy()->endOfWeek()->endOfDay();

        // Todos os agendamentos da semana (exceto cancelados)
        $appointments = Appointment::query()
            ->with(['items.service'])
            ->whereBetween('scheduled_at', [$startOfWeek, $endOfWeek])
            ->whereNotIn('status', [AppointmentStatus::Cancelled, AppointmentStatus::NoShow])
            ->get();

        // --- Totais ---
        $totalAppointments = $appointments->count();
        $revenueExpected = $appointments->whereIn('status', [AppointmentStatus::Pending, AppointmentStatus::Confirmed])->sum('total_cents');
        $revenueRealized = $appointments->where('status', AppointmentStatus::Completed)->sum('total_cents');

        // --- Minutos agendados / Minutos disponíveis ---
        $scheduledMinutes = $appointments->sum('total_duration_minutes');
        $availableMinutes = $this->calculateAvailableMinutes($startOfWeek, $endOfWeek);
        $occupancyPercent = $availableMinutes > 0 ? round(($scheduledMinutes / $availableMinutes) * 100, 1) : 0;

        // --- Gráfico Diário ---
        $daily = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $startOfWeek->copy()->addDays($i);
            $dayAppointments = $appointments->filter(fn ($a) => $a->scheduled_at->isSameDay($day));

            $daily[] = [
                'date' => $day->format('Y-m-d'),
                'label' => $day->isoFormat('ddd'), // seg, ter, qua...
                'appointments' => $dayAppointments->count(),
                'revenue_cents' => $dayAppointments->sum('total_cents'),
            ];
        }

        // --- Top Serviços ---
        $topServices = $appointments->flatMap->items
            ->groupBy('service_id')
            ->map(function ($items) {
                return [
                    'name' => $items->first()->service->name,
                    'count' => $items->count(),
                    'revenue_cents' => $items->sum('price_cents_at_booking'),
                ];
            })
            ->sortByDesc('count')
            ->take(5)
            ->values();

        return Inertia::render('admin/dashboard', [
            'weekLabel' => $startOfWeek->format('d/m').' a '.$endOfWeek->format('d/m'),
            'weekOffset' => $weekOffset,
            'summary' => [
                'total_appointments' => $totalAppointments,
                'revenue_expected_cents' => $revenueExpected,
                'revenue_realized_cents' => $revenueRealized,
                'occupancy_percent' => $occupancyPercent,
            ],
            'daily' => $daily,
            'topServices' => $topServices,
        ]);
    }

    private function calculateAvailableMinutes(CarbonInterface $start, CarbonInterface $end): int
    {
        $hours = config('salon.business_hours');
        $totalMinutes = 0;
        $current = $start->copy();

        while ($current <= $end) {
            $dayKey = strtolower($current->format('D'));
            $range = $hours[$dayKey] ?? null;

            if ($range) {
                [$open, $close] = $range;
                $openTime = $current->copy()->setTimeFromTimeString($open);
                $closeTime = $current->copy()->setTimeFromTimeString($close);
                $totalMinutes += (int) $openTime->diffInMinutes($closeTime);
            }

            $current = $current->addDay();
        }

        return $totalMinutes;
    }
}
