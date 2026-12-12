<?php

namespace App\Models;

use App\Enums\ServiceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'appointment_id',
    'service_id',
    'status',
    'price_cents_at_booking',
    'duration_minutes_at_booking',
])]
class AppointmentService extends Model
{
    protected $table = 'appointment_service';

    protected function casts(): array
    {
        return [
            'price_cents_at_booking' => 'integer',
            'duration_minutes_at_booking' => 'integer',
            'status' => ServiceStatus::class,
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
