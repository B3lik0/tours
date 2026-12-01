<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\Alerts\OperationalAlert;
use App\Services\Checkout\OrderConfirmation;
use App\Services\Checkout\OrderExpiration;
use App\Services\Stripe\StripeGateway;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class StripeReconcile extends Command
{
    protected $signature = 'stripe:reconcile';

    protected $description = 'Reconcile pending orders past their Stripe session lifetime against Stripe';

    public function handle(
        StripeGateway $gateway,
        OrderConfirmation $confirmation,
        OrderExpiration $expiration,
        OperationalAlert $alerts,
    ): int {
        $orders = Order::query()
            ->where('estado_codigo', 'pendiente')
            ->whereNotNull('stripe_session_id')
            ->where('created_at', '<=', now()->subMinutes((int) config('stripe.session_minutes') + 1))
            ->orderBy('id')
            ->get();

        $confirmed = 0;
        $expired = 0;

        foreach ($orders as $order) {
            try {
                $session = $gateway->retrieveSession((string) $order->stripe_session_id);
            } catch (Throwable $exception) {
                Log::warning('Could not retrieve the Stripe session during reconciliation', [
                    'order_id' => $order->id,
                    'exception' => $exception,
                ]);

                continue;
            }

            if ($session->isPaid()) {
                if ($confirmation->handlePaidSession($order, $session)->isConfirmed()) {
                    $confirmed++;

                    $alerts->notify('reconcile.corrected_order', __('admin.alerts.codes.reconcile_corrected_order'), [
                        'order_id' => $order->id,
                        'booking_code' => $order->booking_code,
                    ], 'info');
                }

                continue;
            }

            if ($session->isExpired()) {
                if ($expiration->expire($order)) {
                    $expired++;
                }

                continue;
            }

            try {
                $gateway->expireSession($session->id);
            } catch (Throwable $exception) {
                Log::warning('Could not expire an open Stripe session during reconciliation', [
                    'order_id' => $order->id,
                    'exception' => $exception,
                ]);

                continue;
            }

            if ($expiration->expire($order)) {
                $expired++;
            }
        }

        $this->info("Reconciled: {$confirmed} confirmed, {$expired} expired.");

        return self::SUCCESS;
    }
}
