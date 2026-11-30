<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoEventoAnalitica extends Model
{
    protected $table = 'tipo_evento_analitica';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['codigo', 'nombre', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function events(): HasMany
    {
        return $this->hasMany(AnalyticsEvent::class, 'tipo_evento_codigo', 'codigo');
    }
}
