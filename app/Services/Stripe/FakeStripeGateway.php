<?php

namespace App\Services\Stripe;

use RuntimeException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\WebhookSignature;

/**
 * In-memory gateway bound only in the testing environment. It records every
 * call, returns deterministic ids and can simulate failures. Webhook
 * signatures are verified locally with the same SDK helper used by Stripe.
 */
final class FakeStripeGateway implements StripeGateway
{
    /** @var array<int, array<string, mixed>> */
    public array $createdSessions = [];

    /** @var array<int, string> */
    public array $retrievedSessions = [];

    /** @var array<int, string> */
    public array $expiredSessions = [];

    /** @var array<int, array{payload: array<string, mixed>, idempotency_key: string}> */
    public array $refunds = [];

    public bool $failCreateSession = false;

    public bool $failExpireSession = false;

    public bool $failRefund = false;

    /** Throws this exact exception from createRefund() (e.g. a Stripe API error or a timeout). */
    public ?\Throwable $refundException = null;

    /** @var array<string, array<string, mixed>> */
    private array $sessions = [];

    private int $counter = 0;

    public function createCheckoutSession(array $payload): StripeSession
    {
        if ($this->failCreateSession) {
            throw new RuntimeException('Fake Stripe failure: checkout session could not be created.');
        }

        $this->createdSessions[] = $payload;
        $this->counter++;

        $id = 'cs_test_'.$this->counter;
        $currency = 'mxn';
        $amount = 0;

        foreach ($payload['line_items'] ?? [] as $line) {
            $priceData = $line['price_data'] ?? [];
            $currency = (string) ($priceData['currency'] ?? $currency);
            $amount += (int) ($priceData['unit_amount'] ?? 0) * (int) ($line['quantity'] ?? 1);
        }

        $this->sessions[$id] = [
            'id' => $id,
            'object' => 'checkout.session',
            'url' => 'https://checkout.stripe.test/'.$id,
            'status' => 'open',
            'payment_status' => 'unpaid',
            'amount_total' => $amount,
            'currency' => $currency,
            'payment_intent' => 'pi_test_'.$this->counter,
            'metadata' => $payload['metadata'] ?? [],
            'client_reference_id' => $payload['client_reference_id'] ?? null,
        ];

        return StripeSession::fromArray($this->sessions[$id]);
    }

    public function retrieveSession(string $sessionId): StripeSession
    {
        $this->retrievedSessions[] = $sessionId;

        return StripeSession::fromArray($this->sessionPayload($sessionId));
    }

    public function expireSession(string $sessionId): void
    {
        if ($this->failExpireSession) {
            throw new RuntimeException('Fake Stripe failure: checkout session could not be expired.');
        }

        $this->expiredSessions[] = $sessionId;
        $this->sessionPayload($sessionId);
        $this->sessions[$sessionId]['status'] = 'expired';
    }

    public function createRefund(array $payload, string $idempotencyKey): StripeRefundResult
    {
        if ($this->refundException !== null) {
            throw $this->refundException;
        }

        if ($this->failRefund) {
            throw new RuntimeException('Fake Stripe failure: refund could not be created.');
        }

        $this->refunds[] = [
            'payload' => $payload,
            'idempotency_key' => $idempotencyKey,
        ];

        return new StripeRefundResult('re_test_'.count($this->refunds), 'succeeded');
    }

    public function constructEvent(string $payload, string $signatureHeader): array
    {
        $secret = (string) config('services.stripe.webhook_secret');

        if ($secret === '') {
            throw new InvalidWebhookSignature('Webhook secret is not configured.');
        }

        try {
            WebhookSignature::verifyHeader($payload, $signatureHeader, $secret);
        } catch (SignatureVerificationException $exception) {
            throw new InvalidWebhookSignature($exception->getMessage(), previous: $exception);
        }

        $event = json_decode($payload, true);

        if (! is_array($event)) {
            throw new InvalidWebhookSignature('Invalid webhook payload.');
        }

        return $event;
    }

    public static function sign(string $payload, ?string $secret = null): string
    {
        $secret ??= (string) config('services.stripe.webhook_secret');

        return WebhookSignature::generateSignatureHeader($payload, $secret);
    }

    /**
     * @return array<string, mixed>
     */
    public function sessionPayload(string $sessionId): array
    {
        if (! isset($this->sessions[$sessionId])) {
            throw new RuntimeException("Fake Stripe failure: unknown session {$sessionId}.");
        }

        return $this->sessions[$sessionId];
    }

    /**
     * @return array<string, mixed>
     */
    public function markSessionPaid(
        string $sessionId,
        ?int $amountTotal = null,
        ?string $currency = null,
        ?string $paymentIntent = null,
    ): array {
        $session = $this->sessionPayload($sessionId);
        $session['payment_status'] = 'paid';
        $session['amount_total'] = $amountTotal ?? $session['amount_total'];
        $session['currency'] = $currency ?? $session['currency'];
        $session['payment_intent'] = $paymentIntent ?? $session['payment_intent'];

        return $this->sessions[$sessionId] = $session;
    }

    /**
     * @return array<string, mixed>
     */
    public function markSessionExpired(string $sessionId): array
    {
        $session = $this->sessionPayload($sessionId);
        $session['status'] = 'expired';
        $session['payment_status'] = 'unpaid';

        return $this->sessions[$sessionId] = $session;
    }
}
