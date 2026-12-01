<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    protected $table = 'refund';

    protected $fillable = [
        'order_id',
        'order_item_id',
        'payment_id',
        'amount',
        'moneda_codigo',
        'estado_codigo',
        'stripe_refund_id',
        'idempotency_key',
        'reason',
        'retry_count',
    ];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'retry_count' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function moneda(): BelongsTo
    {
        return $this->belongsTo(Moneda::class, 'moneda_codigo', 'codigo');
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoReembolso::class, 'estado_codigo', 'codigo');
    }
}
