<?php

namespace App\Services\Stripe;

use Stripe\Checkout\Session;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Refund;
use Stripe\Stripe;
use Stripe\Webhook;
use UnexpectedValueException;

final class StripeSdkGateway implements StripeGateway
{
    public function __construct()
    {
        Stripe::setApiKey((string) config('services.stripe.secret'));
        Stripe::setApiVersion((string) config('stripe.api_version'));
    }

    public function createCheckoutSession(array $payload): StripeSession
    {
        return StripeSession::fromObject(Session::create($payload));
    }

    public function retrieveSession(string $sessionId): StripeSession
    {
        return StripeSession::fromObject(Session::retrieve($sessionId));
    }

    public function expireSession(string $sessionId): void
    {
        Session::expire($sessionId);
    }

    public function createRefund(array $payload, string $idempotencyKey): StripeRefundResult
    {
        return StripeRefundResult::fromObject(Refund::create($payload, [
            'idempotency_key' => $idempotencyKey,
        ]));
    }

    public function constructEvent(string $payload, string $signatureHeader): array
    {
        try {
            $event = Webhook::constructEvent(
                $payload,
                $signatureHeader,
                (string) config('services.stripe.webhook_secret'),
            );
        } catch (SignatureVerificationException|UnexpectedValueException $exception) {
            throw new InvalidWebhookSignature($exception->getMessage(), previous: $exception);
        }

        return $event->toArray();
    }
}
