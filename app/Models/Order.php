<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Order extends Model
{
    protected $table = 'order';

    protected $fillable = [
        'public_token',
        'booking_code',
        'user_id',
        'contact_name',
        'contact_email',
        'contact_phone',
        'estado_codigo',
        'total',
        'moneda_codigo',
        'locale',
        'terms_accepted_at',
        'invoice_requested_at',
        'stripe_session_id',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'integer',
            'terms_accepted_at' => 'datetime',
            'invoice_requested_at' => 'datetime',
            'confirmation_email_attempts' => 'integer',
            'confirmation_email_sent_at' => 'datetime',
            'confirmation_email_last_attempt_at' => 'datetime',
            'internal_notice_sent_at' => 'datetime',
            'late_payment_email_sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoOrden::class, 'estado_codigo', 'codigo');
    }

    public function moneda(): BelongsTo
    {
        return $this->belongsTo(Moneda::class, 'moneda_codigo', 'codigo');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function lines(): HasManyThrough
    {
        return $this->hasManyThrough(
            OrderItemLine::class,
            OrderItem::class,
            'order_id',
            'order_item_id',
            'id',
            'id'
        );
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function warningAcks(): HasMany
    {
        return $this->hasMany(OrderWarningAck::class);
    }

    public function holds(): HasMany
    {
        return $this->hasMany(CapacityHold::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /**
     * Audit entries written for this order (refunds, cancellations, reschedules).
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'entity_id')
            ->where('entity_type', 'order');
    }
}
