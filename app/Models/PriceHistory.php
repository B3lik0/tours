<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceHistory extends Model
{
    protected $table = 'price_history';

    protected $fillable = [
        'entity_type',
        'entity_id',
        'moneda_codigo',
        'old_value',
        'new_value',
        'changed_by',
        'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'entity_id' => 'integer',
            'old_value' => 'integer',
            'new_value' => 'integer',
            'changed_at' => 'datetime',
        ];
    }

    public function moneda(): BelongsTo
    {
        return $this->belongsTo(Moneda::class, 'moneda_codigo', 'codigo');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
