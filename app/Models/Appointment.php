<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Enums\ServiceStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $created_by_user_id
 * @property Carbon $scheduled_at
 * @property int $total_duration_minutes
 * @property int $total_cents
 * @property AppointmentStatus $status
 * @property string|null $notes
 * @property Carbon|null $confirmed_at
 * @property int|null $confirmed_by_user_id
 */
#[Fillable(['user_id', 'created_by_user_id', 'scheduled_at', 'total_duration_minutes', 'total_cents', 'status', 'notes', 'confirmed_at', 'confirmed_by_user_id'])]
class Appointment extends Model
{
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'total_duration_minutes' => 'integer',
            'total_cents' => 'integer',
            'status' => AppointmentStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by_user_id');
    }

    /**
     * @return HasMany<AppointmentService, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(AppointmentService::class);
    }

    public function endsAt(): Carbon
    {
        return $this->scheduled_at->copy()->addMinutes($this->total_duration_minutes);
    }

    /**
     * @param  Builder<Appointment>  $query
     * @return Builder<Appointment>
     */
    public function scopeOverlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): Builder
    {
        /** @var Connection $connection */
        $connection = $query->getConnection();
        $driver = $connection->getDriverName();

        $endExpr = match ($driver) {
            'sqlite' => "datetime(scheduled_at, '+' || total_duration_minutes || ' minutes')",
            'pgsql' => "scheduled_at + (total_duration_minutes || ' minutes')::interval",
            'mysql', 'mariadb' => 'DATE_ADD(scheduled_at, INTERVAL total_duration_minutes MINUTE)',
            default => throw new \RuntimeException("Unsupported DB driver: {$driver}"),
        };

        return $query->where('scheduled_at', '<', $end)
            ->whereRaw("{$endExpr} > ?", [$start->format('Y-m-d H:i:s')]);
    }

    /**
     * @param  Builder<Appointment>  $query
     * @return Builder<Appointment>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('status', [AppointmentStatus::Cancelled, AppointmentStatus::NoShow]);
    }

    public function refreshStatusFromItems(): void
    {
        $items = $this->items()->get();

        if ($items->isEmpty() || $this->status->isFinal()) {
            return;
        }

        $allCancelled = $items->every(fn ($i) => $i->status === ServiceStatus::Cancelled);
        $allCompleted = $items->every(fn ($i) => $i->status === ServiceStatus::Completed);

        if ($allCancelled) {
            $this->update(['status' => AppointmentStatus::Cancelled]);
        } elseif ($allCompleted) {
            $this->update(['status' => AppointmentStatus::Completed]);
        }
    }
}
