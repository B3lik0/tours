<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    protected $table = 'payment';

    protected $fillable = [
        'order_id',
        'stripe_payment_intent_id',
        'amount',
        'moneda_codigo',
        'estado_codigo',
    ];

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function moneda(): BelongsTo
    {
        return $this->belongsTo(Moneda::class, 'moneda_codigo', 'codigo');
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoPago::class, 'estado_codigo', 'codigo');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }
}
