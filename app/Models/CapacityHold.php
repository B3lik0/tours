<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CapacityHold extends Model
{
    protected $table = 'capacity_hold';

    protected $fillable = ['departure_id', 'order_id', 'people', 'expires_at'];

    protected function casts(): array
    {
        return [
            'people' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    public function departure(): BelongsTo
    {
        return $this->belongsTo(Departure::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
