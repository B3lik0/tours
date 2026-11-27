<?php

namespace Tests\Feature\Mail;

use App\Models\Order;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Facade;
use Mockery;
use RuntimeException;
use Tests\Feature\Checkout\CheckoutTestCase;

abstract class MailTestCase extends CheckoutTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.internal_to' => 'team@example.com']);
    }

    protected function checkoutOrder(string $locale = 'es'): Order
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        return $this->startCheckout(['locale' => $locale])->order->fresh();
    }

    protected function confirmedOrder(string $locale = 'es'): Order
    {
        $order = $this->checkoutOrder($locale);

        Order::query()->whereKey($order->id)->update(['estado_codigo' => 'confirmada']);

        return $order->fresh();
    }

    protected function latePaymentOrder(string $locale = 'es'): Order
    {
        $order = $this->confirmedOrder($locale);

        Order::query()->whereKey($order->id)->update(['estado_codigo' => 'pagada_sin_cupo']);

        return $order->fresh();
    }

    /**
     * Simulates the SMTP transport failing; the mailer contract is replaced
     * because MailFake never throws.
     */
    protected function fakeFailingMailer(): void
    {
        $manager = Mockery::mock(MailManager::class);
        $manager->shouldReceive('to')->andReturnSelf();
        $manager->shouldReceive('bcc')->andReturnSelf();
        $manager->shouldReceive('send')->andThrow(new RuntimeException('SMTP is down'));

        $this->app->instance('mail.manager', $manager);
        Facade::clearResolvedInstance('mail.manager');
    }
}
