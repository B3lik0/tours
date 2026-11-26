<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderWarningAck extends Model
{
    protected $table = 'order_warning_ack';

    protected $fillable = ['order_id', 'copied_text', 'amount', 'accepted_at'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'accepted_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
