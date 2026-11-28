<?php

namespace App\Services\Orders;

use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;

/**
 * Eligibility rules for a customer cancelling one of their own reservations.
 * The same rules back the booking page and the Livewire action, so the button
 * and the server guard never disagree.
 */
final class CustomerCancellation
{
    public const ELIGIBLE = 'eligible';

    public const NOT_OWNER = 'not_owner';

    public const ORDER_NOT_CANCELLABLE = 'order_not_cancellable';

    public const ITEM_NOT_CANCELLABLE = 'item_not_cancellable';

    public const DEPARTED = 'departed';

    public const WITHIN_WINDOW = 'within_window';

    public const NO_PAYMENT = 'no_payment';

    public function __construct(private readonly CancellationService $cancellations) {}

    public function eligibility(OrderItem $item, User $user): CustomerCancellationResult
    {
        $order = $item->order;

        if ($order === null || (int) $order->user_id !== (int) $user->id) {
            return new CustomerCancellationResult(self::NOT_OWNER);
        }

        if ($order->estado_codigo !== 'confirmada') {
            return new CustomerCancellationResult(self::ORDER_NOT_CANCELLABLE);
        }

        if ($item->estado_codigo !== 'confirmado') {
            return new CustomerCancellationResult(self::ITEM_NOT_CANCELLABLE);
        }

        $departure = $item->departure;

        if ($departure === null) {
            return new CustomerCancellationResult(self::ITEM_NOT_CANCELLABLE);
        }

        if ($departure->starts_at->lte(now())) {
            return new CustomerCancellationResult(self::DEPARTED);
        }

        if (! $this->cancellations->fullRefundDue($item)) {
            return new CustomerCancellationResult(self::WITHIN_WINDOW);
        }

        $hasPaidPayment = Payment::query()
            ->where('order_id', $order->id)
            ->where('estado_codigo', 'pagado')
            ->whereNotNull('stripe_payment_intent_id')
            ->exists();

        if (! $hasPaidPayment) {
            return new CustomerCancellationResult(self::NO_PAYMENT);
        }

        return new CustomerCancellationResult(self::ELIGIBLE, (int) $item->subtotal);
    }
}

final class CustomerCancellationResult
{
    public function __construct(
        public readonly string $reason,
        public readonly int $refundAmount = 0,
    ) {}

    public function isEligible(): bool
    {
        return $this->reason === CustomerCancellation::ELIGIBLE;
    }
}
