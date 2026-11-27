<?php

namespace App\Models;

use App\Services\Availability;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class Departure extends Model
{
    protected $table = 'departure';

    protected $fillable = ['tour_id', 'starts_at', 'capacity', 'estado_codigo'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'capacity' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Departure $departure): void {
            if (! $departure->isDirty('capacity')) {
                return;
            }

            $used = Availability::used($departure);

            if ((int) $departure->capacity < $used) {
                throw ValidationException::withMessages([
                    'capacity' => __('admin.departures.capacity_below_booked', ['booked' => $used]),
                ]);
            }
        });
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoSalida::class, 'estado_codigo', 'codigo');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(DeparturePrice::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function holds(): HasMany
    {
        return $this->hasMany(CapacityHold::class);
    }
}
