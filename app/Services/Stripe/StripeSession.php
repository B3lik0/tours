<?php

namespace App\Services\Stripe;

final readonly class StripeSession
{
    /**
     * @param  array<string, string>  $metadata
     */
    public function __construct(
        public string $id,
        public ?string $url,
        public string $status,
        public ?string $paymentStatus,
        public ?int $amountTotal,
        public ?string $currency,
        public ?string $paymentIntentId,
        public array $metadata = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $paymentIntent = $data['payment_intent'] ?? null;

        if (is_array($paymentIntent)) {
            $paymentIntent = $paymentIntent['id'] ?? null;
        }

        return new self(
            id: (string) ($data['id'] ?? ''),
            url: isset($data['url']) ? (string) $data['url'] : null,
            status: (string) ($data['status'] ?? 'open'),
            paymentStatus: isset($data['payment_status']) ? (string) $data['payment_status'] : null,
            amountTotal: isset($data['amount_total']) ? (int) $data['amount_total'] : null,
            currency: isset($data['currency']) ? (string) $data['currency'] : null,
            paymentIntentId: is_string($paymentIntent) && $paymentIntent !== '' ? $paymentIntent : null,
            metadata: is_array($data['metadata'] ?? null) ? $data['metadata'] : [],
        );
    }

    /**
     * @param  object  $session  Stripe\Checkout\Session
     */
    public static function fromObject(object $session): self
    {
        return self::fromArray($session->toArray());
    }

    public function isPaid(): bool
    {
        return $this->paymentStatus === 'paid';
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired';
    }
}
