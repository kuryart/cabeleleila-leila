<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;
use App\Services\AppointmentScheduler;

class AppointmentPolicy
{
    public function __construct(private AppointmentScheduler $scheduler) {}

    public function view(User $user, Appointment $appointment): bool
    {
        return $user->isAdmin() || $user->id === $appointment->user_id;
    }

    public function update(User $user, Appointment $appointment): bool
    {
        if ($user->isAdmin()) {
            return $this->scheduler->canBeChangedByAdmin($appointment);
        }

        return $user->id === $appointment->user_id
            && $this->scheduler->canBeChangedByClient($appointment);
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        return $this->update($user, $appointment);
    }

    public function confirm(User $user, Appointment $appointment): bool
    {
        return $user->isAdmin();
    }

    public function updateItemStatus(User $user, Appointment $appointment): bool
    {
        return $user->isAdmin();
    }
}
