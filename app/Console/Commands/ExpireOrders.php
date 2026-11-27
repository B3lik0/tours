<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\Checkout\OrderExpiration;
use App\Services\Stripe\StripeGateway;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExpireOrders extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Expire pending orders whose capacity holds have expired';

    public function handle(StripeGateway $gateway, OrderExpiration $expiration): int
    {
        $orders = Order::query()
            ->where('estado_codigo', 'pendiente')
            ->whereDoesntHave('holds', fn ($query) => $query->where('expires_at', '>', now()))
            ->orderBy('id')
            ->get();

        $expired = 0;

        foreach ($orders as $order) {
            if ($order->stripe_session_id !== null) {
                try {
                    $gateway->expireSession($order->stripe_session_id);
                } catch (Throwable $exception) {
                    Log::warning('Could not expire the Stripe session; continuing with the order', [
                        'order_id' => $order->id,
                        'exception' => $exception,
                    ]);
                }
            }

            if ($expiration->expire($order)) {
                $expired++;
            }
        }

        $this->info("Expired {$expired} order(s).");

        return self::SUCCESS;
    }
}
