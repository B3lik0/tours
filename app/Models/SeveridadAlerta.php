<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeveridadAlerta extends Model
{
    protected $table = 'severidad_alerta';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['codigo', 'nombre', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }
}
