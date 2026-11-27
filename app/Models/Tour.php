<?php

namespace App\Models;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Tour extends Model
{
    protected $table = 'tour';

    protected $fillable = [
        'slug',
        'estado_codigo',
        'duration_minutes',
        'timezone',
        'booking_cutoff_hours',
        'cancellation_hours',
        'min_people',
        'max_people',
        'requires_adult',
        'is_featured',
        'featured_order',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'booking_cutoff_hours' => 'integer',
            'cancellation_hours' => 'integer',
            'min_people' => 'integer',
            'max_people' => 'integer',
            'requires_adult' => 'boolean',
            'is_featured' => 'boolean',
            'featured_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Tour $tour): void {
            $user = auth()->user();

            if (! $user || $user->isAdmin() || ! $tour->exists) {
                return;
            }

            if ($tour->isDirty(['estado_codigo', 'is_featured', 'featured_order'])) {
                throw new AuthorizationException(__('admin.forbidden'));
            }
        });
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoTour::class, 'estado_codigo', 'codigo');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(TourTraduccion::class);
    }

    public function translation(string $lang): ?TourTraduccion
    {
        return $this->translations->firstWhere('idioma_codigo', $lang);
    }

    public function idiomas(): BelongsToMany
    {
        return $this->belongsToMany(Idioma::class, 'tour_idioma', 'tour_id', 'idioma_codigo');
    }

    public function media(): HasMany
    {
        return $this->hasMany(TourMedia::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(ParticipantCategory::class);
    }

    public function prices(): HasManyThrough
    {
        return $this->hasManyThrough(
            CategoryPrice::class,
            ParticipantCategory::class,
            'tour_id',
            'participant_category_id',
            'id',
            'id'
        );
    }

    public function departures(): HasMany
    {
        return $this->hasMany(Departure::class);
    }

    public function warnings(): HasMany
    {
        return $this->hasMany(TourWarning::class);
    }
}
