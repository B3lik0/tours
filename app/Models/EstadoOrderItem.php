<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EstadoOrderItem extends Model
{
    protected $table = 'estado_order_item';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['codigo', 'nombre', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'estado_codigo', 'codigo');
    }
}
