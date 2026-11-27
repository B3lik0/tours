<?php

namespace App\Http\Controllers;

use App\Services\Checkout\StripeEventHandler;
use App\Services\Stripe\InvalidWebhookSignature;
use App\Services\Stripe\StripeGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, StripeGateway $gateway, StripeEventHandler $handler): Response
    {
        try {
            $event = $gateway->constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature', '')
            );
        } catch (InvalidWebhookSignature $exception) {
            Log::warning('Stripe webhook rejected: invalid signature', [
                'exception' => $exception,
            ]);

            return response('Invalid signature', 400);
        }

        try {
            $handler->handle($event);
        } catch (Throwable $exception) {
            Log::error('Stripe webhook processing failed', [
                'type' => $event['type'] ?? null,
                'event_id' => $event['id'] ?? null,
                'exception' => $exception,
            ]);

            return response('Webhook processing failed', 500);
        }

        return response('', 200);
    }
}
