<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TourIdioma extends Model
{
    protected $table = 'tour_idioma';

    protected $fillable = ['tour_id', 'idioma_codigo'];

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function idioma(): BelongsTo
    {
        return $this->belongsTo(Idioma::class, 'idioma_codigo', 'codigo');
    }
}
