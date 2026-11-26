<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoAdvertencia extends Model
{
    protected $table = 'tipo_advertencia';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['codigo', 'nombre', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function warnings(): HasMany
    {
        return $this->hasMany(TourWarning::class, 'tipo_advertencia_codigo', 'codigo');
    }
}
