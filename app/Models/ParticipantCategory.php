<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParticipantCategory extends Model
{
    protected $table = 'participant_category';

    protected $fillable = [
        'tour_id',
        'age_from',
        'age_to',
        'is_national',
        'occupies_capacity',
        'is_reference_from',
        'position',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'age_from' => 'integer',
            'age_to' => 'integer',
            'is_national' => 'boolean',
            'occupies_capacity' => 'boolean',
            'is_reference_from' => 'boolean',
            'position' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ParticipantCategoryTraduccion::class);
    }

    public function translation(string $lang): ?ParticipantCategoryTraduccion
    {
        return $this->translations->firstWhere('idioma_codigo', $lang);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(CategoryPrice::class);
    }

    public function departurePrices(): HasMany
    {
        return $this->hasMany(DeparturePrice::class);
    }
}
