<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\ServiceStatus;
use App\Exceptions\SlotUnavailableException;
use App\Mail\AppointmentCancelled;
use App\Mail\AppointmentConfirmed;
use App\Mail\AppointmentCreated;
use App\Mail\AppointmentRescheduled;
use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\BookingLock;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class AppointmentScheduler
{
    /**
     * @param  array<int, int>  $serviceIds
     */
    public function create(
        User $client,
        array $serviceIds,
        CarbonInterface $scheduledAt,
        ?User $createdBy = null,
        ?string $notes = null,
    ): Appointment {
        $services = Service::active()->whereIn('id', $serviceIds)->get();

        if ($services->count() !== count($serviceIds)) {
            throw new \InvalidArgumentException('Um ou mais serviços são inválidos ou estão inativos.');
        }

        $totalDuration = (int) $services->sum('duration_minutes');
        $totalCents = (int) $services->sum('price_cents');

        $appointment = Appointment::create([
            'user_id' => $client->id,
            'created_by_user_id' => $createdBy?->id,
            'scheduled_at' => $scheduledAt,
            'total_duration_minutes' => $totalDuration,
            'total_cents' => $totalCents,
            'status' => AppointmentStatus::Pending,
            'notes' => $notes,
        ]);

        $appointment->items()->createMany(
            $services->map(fn (Service $s) => [
                'service_id' => $s->id,
                'status' => ServiceStatus::Pending,
                'price_cents_at_booking' => $s->price_cents,
                'duration_minutes_at_booking' => $s->duration_minutes,
            ])->all()
        );

        $appointment->loadMissing(['items.service', 'client']);
        Mail::to($client->email)->queue(new AppointmentCreated($appointment));

        return $appointment->fresh(['items.service', 'client']);
    }

    /**
     * @param  array<int, int>  $serviceIds
     */
    public function createSafely(
        User $client,
        array $serviceIds,
        CarbonInterface $scheduledAt,
        ?User $createdBy = null,
        ?string $notes = null,
    ): Appointment {
        $dateKey = $scheduledAt->toDateString();

        return DB::transaction(function () use ($client, $serviceIds, $scheduledAt, $createdBy, $notes, $dateKey) {
            BookingLock::firstOrCreate(['date' => $dateKey]);
            BookingLock::where('date', $dateKey)->lockForUpdate()->first();

            $services = Service::active()->whereIn('id', $serviceIds)->get();
            if ($services->count() !== count($serviceIds)) {
                throw new \InvalidArgumentException('Um ou mais serviços são inválidos ou estão inativos.');
            }
            $duration = (int) $services->sum('duration_minutes');
            $end = $scheduledAt->copy()->addMinutes($duration);

            $conflict = Appointment::overlapping($scheduledAt, $end)
                ->active()
                ->exists();

            if ($conflict) {
                throw new SlotUnavailableException;
            }

            return $this->create($client, $serviceIds, $scheduledAt, $createdBy, $notes);
        });
    }

    public function canBeChangedByClient(Appointment $appointment): bool
    {
        if ($appointment->status->isFinal()) {
            return false;
        }

        $window = (int) config('salon.client_change_window_days', 2);

        return now()->addDays($window)->lessThanOrEqualTo($appointment->scheduled_at);
    }

    public function canBeChangedByAdmin(Appointment $appointment): bool
    {
        return ! $appointment->status->isFinal();
    }

    /**
     * @param  array<int, int>|null  $newServiceIds
     */
    public function reschedule(
        Appointment $appointment,
        CarbonInterface $newDate,
        User $by,
        ?array $newServiceIds = null,
    ): Appointment {
        $isAdmin = $by->isAdmin();

        if ($isAdmin ? ! $this->canBeChangedByAdmin($appointment) : ! $this->canBeChangedByClient($appointment)) {
            throw new SlotUnavailableException(
                $isAdmin
                    ? 'Este agendamento já foi finalizado e não pode ser alterado.'
                    : 'Alterações só podem ser feitas até '.config('salon.client_change_window_days', 2).' dias antes. Ligue para o salão.'
            );
        }

        return DB::transaction(function () use ($appointment, $newDate, $by, $newServiceIds) {
            $dateKey = $newDate->toDateString();
            BookingLock::firstOrCreate(['date' => $dateKey]);
            BookingLock::where('date', $dateKey)->lockForUpdate()->first();

            $serviceIds = $newServiceIds ?? $appointment->items->pluck('service_id')->all();
            $services = Service::active()->whereIn('id', $serviceIds)->get();
            if ($services->count() !== count($serviceIds)) {
                throw new \InvalidArgumentException('Um ou mais serviços são inválidos ou estão inativos.');
            }
            $duration = (int) $services->sum('duration_minutes');
            $end = $newDate->copy()->addMinutes($duration);

            $conflict = Appointment::overlapping($newDate, $end)
                ->active()
                ->where('id', '!=', $appointment->id)
                ->exists();

            if ($conflict) {
                throw new SlotUnavailableException;
            }

            $appointment->update([
                'scheduled_at' => $newDate,
                'total_duration_minutes' => $duration,
                'total_cents' => (int) $services->sum('price_cents'),
                'created_by_user_id' => $appointment->created_by_user_id ?? $by->id,
            ]);

            if ($newServiceIds !== null) {
                $appointment->items()->delete();
                $appointment->items()->createMany(
                    $services->map(fn (Service $s) => [
                        'service_id' => $s->id,
                        'status' => ServiceStatus::Pending,
                        'price_cents_at_booking' => $s->price_cents,
                        'duration_minutes_at_booking' => $s->duration_minutes,
                    ])->all()
                );
            }

            $appointment->refresh()->loadMissing(['items.service', 'client']);
            Mail::to($appointment->client->email)->queue(new AppointmentRescheduled($appointment));

            return $appointment->fresh(['items.service', 'client']);
        });
    }

    /**
     * @return array<int, array{time: string, available: bool}>
     */
    public function availableSlots(CarbonInterface $date): array
    {
        $hours = config('salon.business_hours');
        $dayKey = strtolower($date->format('D'));
        $range = $hours[$dayKey] ?? null;

        if (! $range) {
            return [];
        }

        [$open, $close] = $range;
        $interval = (int) config('salon.slot_interval_minutes', 30);

        $slotStart = $date->copy()->setTimeFromTimeString($open);
        $closeTime = $date->copy()->setTimeFromTimeString($close);

        $existing = Appointment::whereDate('scheduled_at', $date->toDateString())
            ->active()
            ->get(['scheduled_at', 'total_duration_minutes']);

        $slots = [];
        while ($slotStart->copy()->addMinutes($interval)->lessThanOrEqualTo($closeTime)) {
            $slotEnd = $slotStart->copy()->addMinutes($interval);

            $conflict = $existing->first(function ($a) use ($slotStart, $slotEnd) {
                $aStart = $a->scheduled_at;
                $aEnd = $aStart->copy()->addMinutes($a->total_duration_minutes);

                return $aStart < $slotEnd && $aEnd > $slotStart;
            });

            $slots[] = [
                'time' => $slotStart->format('H:i'),
                'available' => ! $conflict && $slotStart->isFuture(),
            ];

            $slotStart = $slotStart->addMinutes($interval);
        }

        return $slots;
    }

    /**
     * @return array<int, string>
     */
    public function availableDates(int $daysAhead = 60): array
    {
        $dates = [];
        $today = now()->startOfDay();

        for ($i = 0; $i < $daysAhead; $i++) {
            $day = $today->copy()->addDays($i);
            if ($this->hasAvailability($day)) {
                $dates[] = $day->toDateString();
            }
        }

        return $dates;
    }

    public function hasAvailability(CarbonInterface $date): bool
    {
        foreach ($this->availableSlots($date) as $slot) {
            if ($slot['available']) {
                return true;
            }
        }

        return false;
    }

    public function cancel(Appointment $appointment, User $by): Appointment
    {
        $isAdmin = $by->isAdmin();

        if ($isAdmin ? ! $this->canBeChangedByAdmin($appointment) : ! $this->canBeChangedByClient($appointment)) {
            throw new SlotUnavailableException(
                $isAdmin
                    ? 'Este agendamento já foi finalizado e não pode ser cancelado.'
                    : 'Cancelamentos só podem ser feitos até '.config('salon.client_change_window_days', 2).' dias antes. Ligue para o salão.'
            );
        }

        return DB::transaction(function () use ($appointment) {
            $appointment->update(['status' => AppointmentStatus::Cancelled]);
            $appointment->items()->update(['status' => ServiceStatus::Cancelled]);

            // Recarrega com as relações necessárias
            $appointment = $appointment->fresh(['items.service', 'client']);

            Mail::to($appointment->client->email)->queue(new AppointmentCancelled($appointment));

            return $appointment;
        });
    }

    public function suggestMergeDate(
        User $client,
        CarbonInterface $proposedDate,
        ?int $excludeId = null,
    ): ?CarbonInterface {
        $startOfWeek = $proposedDate->copy()->startOfWeek()->startOfDay();
        $endOfWeek = $proposedDate->copy()->endOfWeek()->endOfDay();

        $firstExisting = Appointment::query()
            ->where('user_id', $client->id)
            ->active()
            ->whereBetween('scheduled_at', [$startOfWeek, $endOfWeek])
            ->where('scheduled_at', '>=', now())
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->orderBy('scheduled_at')
            ->first();

        if (! $firstExisting) {
            return null;
        }

        if ($firstExisting->scheduled_at->isSameDay($proposedDate)) {
            return null;
        }

        return $firstExisting->scheduled_at;
    }

    public function confirm(Appointment $appointment, User $by): Appointment
    {
        if (! $appointment->status->isFinal() && $appointment->status === AppointmentStatus::Pending) {
            $appointment->update([
                'status' => AppointmentStatus::Confirmed,
                'confirmed_at' => now(),
                'confirmed_by_user_id' => $by->id,
            ]);

            ActivityLog::record('appointment.confirmed', $appointment, $by);

            $appointment->refresh()->loadMissing(['items.service', 'client']);
            Mail::to($appointment->client->email)->queue(new AppointmentConfirmed($appointment));
        }

        return $appointment->fresh(['items.service', 'client', 'confirmedBy']);
    }

    public function updateItemStatus(AppointmentService $item, ServiceStatus $newStatus, User $by): AppointmentService
    {
        $current = $item->status;
        $allowed = match ($current) {
            ServiceStatus::Pending => [ServiceStatus::InProgress, ServiceStatus::Cancelled],
            ServiceStatus::InProgress => [ServiceStatus::Completed, ServiceStatus::Cancelled],
            ServiceStatus::Completed => [ServiceStatus::Pending],
            ServiceStatus::Cancelled => [ServiceStatus::Pending],
        };

        if (! in_array($newStatus, $allowed, true)) {
            throw new \InvalidArgumentException('Transição inválida.');
        }

        $item->update(['status' => $newStatus]);
        /** @var Appointment $appointment */
        $appointment = $item->appointment;
        $statusBefore = $appointment->status->value;

        $appointment->refreshStatusFromItems();
        $appointment->refresh();

        // Se acabou de ser cancelado, dispara o e-mail
        if ($statusBefore !== $appointment->status->value && $appointment->status === AppointmentStatus::Cancelled) {
            $appointment->loadMissing(['items.service', 'client']);
            Mail::to($appointment->client->email)->queue(new AppointmentCancelled($appointment));
        }

        ActivityLog::record('appointment.item.status_changed', $item, $by, [
            'from' => $current->value,
            'to' => $newStatus->value,
        ]);

        return $item->fresh();
    }
}
