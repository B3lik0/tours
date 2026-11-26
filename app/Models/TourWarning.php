<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TourWarning extends Model
{
    protected $table = 'tour_warning';

    protected $fillable = [
        'tour_id',
        'tipo_advertencia_codigo',
        'amount',
        'moneda_codigo',
        'requires_acceptance',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'requires_acceptance' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoAdvertencia::class, 'tipo_advertencia_codigo', 'codigo');
    }

    public function moneda(): BelongsTo
    {
        return $this->belongsTo(Moneda::class, 'moneda_codigo', 'codigo');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(TourWarningTraduccion::class);
    }

    public function translation(string $lang): ?TourWarningTraduccion
    {
        return $this->translations->firstWhere('idioma_codigo', $lang);
    }
}
