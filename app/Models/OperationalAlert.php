<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperationalAlert extends Model
{
    protected $table = 'operational_alert';

    protected $fillable = [
        'code',
        'severity',
        'title',
        'context',
        'dedupe_key',
        'occurrences',
        'occurred_at',
        'resolved_at',
        'resolved_by',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'occurrences' => 'integer',
            'occurred_at' => 'datetime',
            'resolved_at' => 'datetime',
            'resolved_by' => 'integer',
        ];
    }

    public function severidad(): BelongsTo
    {
        return $this->belongsTo(SeveridadAlerta::class, 'severity', 'codigo');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
