<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Moneda extends Model
{
    protected $table = 'moneda';

    protected $primaryKey = 'codigo';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['codigo', 'nombre', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function categoryPrices(): HasMany
    {
        return $this->hasMany(CategoryPrice::class, 'moneda_codigo', 'codigo');
    }

    public function departurePrices(): HasMany
    {
        return $this->hasMany(DeparturePrice::class, 'moneda_codigo', 'codigo');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'moneda_codigo', 'codigo');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'moneda_codigo', 'codigo');
    }
}
