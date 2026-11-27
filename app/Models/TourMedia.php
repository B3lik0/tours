<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TourMedia extends Model
{
    protected $table = 'tour_media';

    protected $fillable = ['tour_id', 'url', 'position'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    /**
     * Seeded rows store absolute URLs; uploads store a public disk path.
     */
    public function getUrlAttribute(mixed $value): string
    {
        if (! is_string($value) || $value === '' || Str::startsWith($value, ['http://', 'https://', '/'])) {
            return (string) $value;
        }

        return Storage::disk('public')->url($value);
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(TourMediaTraduccion::class);
    }

    public function translation(string $lang): ?TourMediaTraduccion
    {
        return $this->translations->firstWhere('idioma_codigo', $lang);
    }
}
