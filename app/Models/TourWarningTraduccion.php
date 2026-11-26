<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TourWarningTraduccion extends Model
{
    protected $table = 'tour_warning_traduccion';

    protected $fillable = ['tour_warning_id', 'idioma_codigo', 'text'];

    public function warning(): BelongsTo
    {
        return $this->belongsTo(TourWarning::class, 'tour_warning_id');
    }

    public function idioma(): BelongsTo
    {
        return $this->belongsTo(Idioma::class, 'idioma_codigo', 'codigo');
    }
}
