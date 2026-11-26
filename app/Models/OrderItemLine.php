<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemLine extends Model
{
    protected $table = 'order_item_line';

    protected $fillable = [
        'order_item_id',
        'participant_category_id',
        'name',
        'quantity',
        'base_price',
        'public_price',
        'fee_percentage_bp',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'base_price' => 'integer',
            'public_price' => 'integer',
            'fee_percentage_bp' => 'integer',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ParticipantCategory::class, 'participant_category_id');
    }
}
