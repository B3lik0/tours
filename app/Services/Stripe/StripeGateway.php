<?php

namespace App\Services\Stripe;

/**
 * Boundary for every call to Stripe. Tests bind FakeStripeGateway, so no
 * request ever reaches the real API while running the test suite.
 */
interface StripeGateway
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function createCheckoutSession(array $payload): StripeSession;

    public function retrieveSession(string $sessionId): StripeSession;

    public function expireSession(string $sessionId): void;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createRefund(array $payload, string $idempotencyKey): StripeRefundResult;

    /**
     * Verifies the signature against the raw request body.
     *
     * @return array<string, mixed> Decoded Stripe event
     *
     * @throws InvalidWebhookSignature
     */
    public function constructEvent(string $payload, string $signatureHeader): array;
}
