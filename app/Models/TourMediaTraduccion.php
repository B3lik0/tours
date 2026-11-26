<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TourMediaTraduccion extends Model
{
    protected $table = 'tour_media_traduccion';

    protected $fillable = ['tour_media_id', 'idioma_codigo', 'alt'];

    public function media(): BelongsTo
    {
        return $this->belongsTo(TourMedia::class, 'tour_media_id');
    }

    public function idioma(): BelongsTo
    {
        return $this->belongsTo(Idioma::class, 'idioma_codigo', 'codigo');
    }
}
