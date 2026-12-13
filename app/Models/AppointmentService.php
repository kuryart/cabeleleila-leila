<?php

namespace App\Models;

use App\Enums\ServiceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $appointment_id
 * @property int $service_id
 * @property ServiceStatus $status
 * @property int $price_cents_at_booking
 * @property int $duration_minutes_at_booking
 * @property-read Appointment $appointment
 * @property-read Service $service
 */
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

    /**
     * @return BelongsTo<Appointment, $this>
     */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
