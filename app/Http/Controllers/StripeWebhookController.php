<?php

namespace App\Http\Controllers;

use App\Services\Alerts\OperationalAlert;
use App\Services\Checkout\StripeEventHandler;
use App\Services\Stripe\InvalidWebhookSignature;
use App\Services\Stripe\StripeGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class StripeWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        StripeGateway $gateway,
        StripeEventHandler $handler,
        OperationalAlert $alerts,
    ): Response {
        try {
            $event = $gateway->constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature', '')
            );
        } catch (InvalidWebhookSignature $exception) {
            // Internet noise: only logged, rate-limited, and never emailed.
            RateLimiter::attempt('stripe-webhook-invalid-signature', 30, function () use ($exception) {
                Log::warning('Stripe webhook rejected: invalid signature', [
                    'exception' => $exception,
                ]);
            }, 60);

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

            $alerts->notify('webhook.handler_failed', __('admin.alerts.codes.webhook_handler_failed'), [
                'event_type' => $event['type'] ?? null,
                'event_id' => $event['id'] ?? null,
                'error' => $exception::class,
            ], 'error');

            return response('Webhook processing failed', 500);
        }

        return response('', 200);
    }
}
