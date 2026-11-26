<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EstadoReembolso extends Model
{
    protected $table = 'estado_reembolso';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['codigo', 'nombre', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class, 'estado_codigo', 'codigo');
    }
}
