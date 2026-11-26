<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    protected $table = 'order_item';

    protected $fillable = ['order_id', 'departure_id', 'estado_codigo', 'subtotal'];

    protected function casts(): array
    {
        return ['subtotal' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function departure(): BelongsTo
    {
        return $this->belongsTo(Departure::class);
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoOrderItem::class, 'estado_codigo', 'codigo');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(OrderItemLine::class);
    }
}
