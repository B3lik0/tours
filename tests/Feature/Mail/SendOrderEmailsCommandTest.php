<?php

namespace Tests\Feature\Mail;

use App\Mail\InternalNewBookingMail;
use App\Mail\LatePaymentNoCapacityMail;
use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendOrderEmailsCommandTest extends MailTestCase
{
    public function test_the_command_retries_a_pending_confirmation_email_only_once(): void
    {
        Mail::fake();

        $order = $this->confirmedOrder('es');

        $this->artisan('orders:send-emails')
            ->expectsOutputToContain('Sent 1 confirmation(s)')
            ->assertSuccessful();

        $this->assertCount(1, Mail::sent(OrderConfirmationMail::class));

        $order->refresh();
        $this->assertNotNull($order->confirmation_email_sent_at);
        $this->assertSame(1, $order->confirmation_email_attempts);

        $this->artisan('orders:send-emails')->assertSuccessful();
        $this->assertCount(1, Mail::sent(OrderConfirmationMail::class));
    }

    public function test_the_command_respects_the_two_minute_backoff(): void
    {
        Mail::fake();

        $order = $this->confirmedOrder('es');

        Order::query()->whereKey($order->id)->update([
            'confirmation_email_attempts' => 1,
            'confirmation_email_last_attempt_at' => now(),
        ]);

        $this->artisan('orders:send-emails')->assertSuccessful();
        Mail::assertNothingSent();

        $this->travel(2)->minutes();

        $this->artisan('orders:send-emails')->assertSuccessful();

        $this->assertCount(1, Mail::sent(OrderConfirmationMail::class));
        $this->assertSame(2, $order->fresh()->confirmation_email_attempts);
    }

    public function test_the_command_stops_after_five_confirmation_attempts(): void
    {
        Mail::fake();
        Log::spy();

        $order = $this->confirmedOrder('es');

        Order::query()->whereKey($order->id)->update([
            'confirmation_email_attempts' => 5,
            'confirmation_email_last_attempt_at' => now()->subMinutes(10),
        ]);

        $this->artisan('orders:send-emails')->assertSuccessful();

        // The exhausted-confirmation alert is a new email; no booking email goes out.
        Mail::assertNotSent(OrderConfirmationMail::class);
        $this->assertSame(5, $order->fresh()->confirmation_email_attempts);

        Log::shouldHaveReceived('error')
            ->withArgs(fn (string $message, array $context = []) => $message === 'Giving up on the order confirmation email'
                && ($context['order_id'] ?? null) === $order->id)
            ->once();
    }

    public function test_the_command_stops_after_twenty_four_hours(): void
    {
        Mail::fake();
        Log::spy();

        $confirmed = $this->confirmedOrder('es');
        $late = $this->latePaymentOrder('en');

        Order::query()->whereKey($confirmed->id)->update([
            'created_at' => now()->subHours(25),
            'updated_at' => now()->subHours(25),
        ]);

        Order::query()->whereKey($late->id)->update([
            'created_at' => now()->subHours(25),
            'updated_at' => now()->subHours(25),
        ]);

        $this->artisan('orders:send-emails')->assertSuccessful();

        // The exhausted-confirmation alert is a new email; no booking email goes out.
        Mail::assertNotSent(OrderConfirmationMail::class);
        Mail::assertNotSent(InternalNewBookingMail::class);
        Mail::assertNotSent(LatePaymentNoCapacityMail::class);

        Log::shouldHaveReceived('error')
            ->withArgs(fn (string $message, array $context = []) => $message === 'Giving up on the order confirmation email'
                && ($context['order_id'] ?? null) === $confirmed->id)
            ->once();

        Log::shouldHaveReceived('error')
            ->withArgs(fn (string $message, array $context = []) => $message === 'Giving up on the internal booking notice'
                && ($context['order_id'] ?? null) === $confirmed->id)
            ->once();

        Log::shouldHaveReceived('error')
            ->withArgs(fn (string $message, array $context = []) => $message === 'Giving up on the late-payment email'
                && ($context['order_id'] ?? null) === $late->id)
            ->once();
    }

    public function test_the_command_retries_internal_notices_and_late_payments(): void
    {
        Mail::fake();

        $confirmed = $this->confirmedOrder('es');
        $late = $this->latePaymentOrder('en');

        Order::query()->whereKey($confirmed->id)->update(['updated_at' => now()->subMinutes(5)]);
        Order::query()->whereKey($late->id)->update([
            'updated_at' => now()->subMinutes(5),
            'confirmation_email_sent_at' => now(),
        ]);

        $late->refresh();
        $this->assertSame('pagada_sin_cupo', $late->estado_codigo);
        $this->assertNull($late->late_payment_email_sent_at);
        $this->assertTrue($late->updated_at->lessThan(now()->subMinutes(4)));
        $this->assertSame(1, Order::query()
            ->where('estado_codigo', 'pagada_sin_cupo')
            ->whereNull('late_payment_email_sent_at')
            ->where('created_at', '>', now()->subDay())
            ->where('updated_at', '<=', now()->subSeconds(120))
            ->count());

        $this->artisan('orders:send-emails')
            ->expectsOutputToContain('Sent 1 confirmation(s), 1 internal notice(s), 1 late-payment email(s).')
            ->assertSuccessful();

        $internal = Mail::sent(InternalNewBookingMail::class);
        $this->assertCount(1, $internal);
        $this->assertTrue($internal->first()->hasTo('team@example.com'));

        $lateMail = Mail::sent(LatePaymentNoCapacityMail::class);
        $this->assertCount(1, $lateMail);
        $this->assertTrue($lateMail->first()->hasTo('ana@example.com'));
        $this->assertTrue($lateMail->first()->hasBcc('team@example.com'));

        $this->assertNotNull($confirmed->fresh()->internal_notice_sent_at);
        $this->assertNotNull($late->fresh()->late_payment_email_sent_at);

        $this->artisan('orders:send-emails')->assertSuccessful();

        $this->assertCount(1, Mail::sent(InternalNewBookingMail::class));
        $this->assertCount(1, Mail::sent(LatePaymentNoCapacityMail::class));
    }
}
