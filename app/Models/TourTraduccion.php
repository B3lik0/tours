<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TourTraduccion extends Model
{
    protected $table = 'tour_traduccion';

    protected $fillable = [
        'tour_id',
        'idioma_codigo',
        'name',
        'summary',
        'description',
        'includes',
        'excludes',
        'location',
        'meeting_point',
        'arrival_instructions',
    ];

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function idioma(): BelongsTo
    {
        return $this->belongsTo(Idioma::class, 'idioma_codigo', 'codigo');
    }
}
