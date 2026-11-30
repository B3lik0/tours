<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalyticsEvent extends Model
{
    protected $table = 'analytics_event';

    /** Only created_at is recorded; analytics rows are never updated. */
    public const UPDATED_AT = null;

    protected $fillable = [
        'tipo_evento_codigo',
        'occurred_at',
        'tour_id',
        'order_id',
        'visitor_hash',
        'locale',
        'moneda_codigo',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'tour_id' => 'integer',
            'order_id' => 'integer',
        ];
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoEventoAnalitica::class, 'tipo_evento_codigo', 'codigo');
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function moneda(): BelongsTo
    {
        return $this->belongsTo(Moneda::class, 'moneda_codigo', 'codigo');
    }
}
