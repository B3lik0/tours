<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParticipantCategoryTraduccion extends Model
{
    protected $table = 'participant_category_traduccion';

    protected $fillable = ['participant_category_id', 'idioma_codigo', 'name'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ParticipantCategory::class, 'participant_category_id');
    }

    public function idioma(): BelongsTo
    {
        return $this->belongsTo(Idioma::class, 'idioma_codigo', 'codigo');
    }
}
