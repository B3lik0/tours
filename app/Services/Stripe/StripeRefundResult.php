<?php

namespace App\Services\Stripe;

final readonly class StripeRefundResult
{
    public function __construct(
        public string $id,
        public string $status,
    ) {}

    /**
     * @param  object  $refund  Stripe\Refund
     */
    public static function fromObject(object $refund): self
    {
        return new self(
            id: (string) $refund->id,
            status: (string) $refund->status,
        );
    }
}
