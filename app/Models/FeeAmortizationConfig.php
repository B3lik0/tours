<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeAmortizationConfig extends Model
{
    protected $table = 'fee_amortization_config';

    protected $fillable = ['moneda_codigo', 'percentage_bp', 'rounding_rule', 'updated_by'];

    protected function casts(): array
    {
        return ['percentage_bp' => 'integer'];
    }

    public function moneda(): BelongsTo
    {
        return $this->belongsTo(Moneda::class, 'moneda_codigo', 'codigo');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
