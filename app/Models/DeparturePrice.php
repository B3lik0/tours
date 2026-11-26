<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeparturePrice extends Model
{
    protected $table = 'departure_price';

    protected $fillable = ['departure_id', 'participant_category_id', 'moneda_codigo', 'base_price'];

    protected function casts(): array
    {
        return ['base_price' => 'integer'];
    }

    public function departure(): BelongsTo
    {
        return $this->belongsTo(Departure::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ParticipantCategory::class, 'participant_category_id');
    }

    public function moneda(): BelongsTo
    {
        return $this->belongsTo(Moneda::class, 'moneda_codigo', 'codigo');
    }
}
