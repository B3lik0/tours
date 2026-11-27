<?php

namespace Tests\Feature\Mail;

use App\Mail\InternalNewBookingMail;
use App\Mail\LatePaymentNoCapacityMail;
use App\Mail\OrderConfirmationMail;
use App\Mail\OrderMailer;
use App\Models\CapacityHold;
use App\Models\Order;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Mail;
use Mockery;
use RuntimeException;
use Tests\Feature\Checkout\Concerns\BuildsCheckout;
use Tests\TestCase;

/**
 * DatabaseMigrations (instead of RefreshDatabase) keeps the test out of a
 * wrapping transaction, so listeners implementing ShouldHandleEventsAfterCommit
 * really run when the webhook transaction commits.
 */
class WebhookOrderEmailTest extends TestCase
{
    use BuildsCheckout;
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootCheckoutEnvironment();
        config(['mail.internal_to' => 'team@example.com']);
    }

    public function test_a_confirmed_webhook_sends_the_traveler_and_internal_emails_once(): void
    {
        Mail::fake();

        $order = $this->placeOrderAndPay('es');

        $confirmation = Mail::sent(OrderConfirmationMail::class);
        $this->assertCount(1, $confirmation);

        /** @var OrderConfirmationMail $mail */
        $mail = $confirmation->first();
        $this->assertTrue($mail->hasTo('ana@example.com'));
        $this->assertSame('es', $mail->locale);
        $this->assertSame('Tu reserva está confirmada: '.$order->booking_code, $mail->subjectLine);
        $this->assertSame('Isla Mujeres en catamarán', $this->tourNameFrom($mail));

        $internal = Mail::sent(InternalNewBookingMail::class);
        $this->assertCount(1, $internal);
        $this->assertTrue($internal->first()->hasTo('team@example.com'));

        $order->refresh();
        $this->assertSame('confirmada', $order->estado_codigo);
        $this->assertSame('es', $order->locale);
        $this->assertNotNull($order->confirmation_email_sent_at);
        $this->assertSame(1, $order->confirmation_email_attempts);
        $this->assertNotNull($order->internal_notice_sent_at);

        // A duplicate delivery and a scheduler-style direct send do not send again.
        $this->webhook($this->completedEvent((string) $order->stripe_session_id))->assertOk();

        $this->assertFalse(app(OrderMailer::class)->sendConfirmation($order->fresh()));

        $this->assertCount(1, Mail::sent(OrderConfirmationMail::class));
        $this->assertCount(1, Mail::sent(InternalNewBookingMail::class));
    }

    public function test_an_english_order_receives_the_english_email(): void
    {
        Mail::fake();

        $order = $this->placeOrderAndPay('en');

        /** @var OrderConfirmationMail $mail */
        $mail = Mail::sent(OrderConfirmationMail::class)->sole();

        $this->assertSame('en', $mail->locale);
        $this->assertSame('Your booking is confirmed: '.$order->booking_code, $mail->subjectLine);
        $this->assertStringContainsString('Your booking is confirmed', $mail->render());
        $this->assertStringContainsString('Isla Mujeres Catamaran', $mail->render());
        $this->assertSame('en', $order->fresh()->locale);
    }

    public function test_the_webhook_still_returns_200_and_keeps_the_order_confirmed_when_the_mailer_throws(): void
    {
        $this->fakeFailingMailer();

        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout(['locale' => 'es']);
        $this->stripe->markSessionPaid($start->order->stripe_session_id);

        $this->webhook($this->completedEvent((string) $start->order->stripe_session_id))->assertOk();

        $order = $start->order->fresh();

        $this->assertSame('confirmada', $order->estado_codigo);
        $this->assertNull($order->confirmation_email_sent_at);
        $this->assertSame(1, $order->confirmation_email_attempts);
        $this->assertNull($order->internal_notice_sent_at);
    }

    public function test_a_late_payment_webhook_sends_the_no_capacity_email_with_the_internal_copy(): void
    {
        Mail::fake();

        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout(['locale' => 'es']);

        CapacityHold::query()
            ->where('order_id', $start->order->id)
            ->update(['expires_at' => now()->subMinute()]);

        $this->stripe->markSessionPaid($start->order->stripe_session_id);
        $departure->update(['capacity' => 0]);

        $this->webhook($this->completedEvent((string) $start->order->stripe_session_id, 'evt_late_mail'))->assertOk();

        $order = $start->order->fresh();

        $this->assertSame('pagada_sin_cupo', $order->estado_codigo);

        /** @var LatePaymentNoCapacityMail $mail */
        $mail = Mail::sent(LatePaymentNoCapacityMail::class)->sole();

        $this->assertTrue($mail->hasTo('ana@example.com'));
        $this->assertTrue($mail->hasBcc('team@example.com'));
        $this->assertStringContainsString('5 a 10 días hábiles', $mail->render());
        $this->assertNotNull($order->late_payment_email_sent_at);
    }

    private function placeOrderAndPay(string $locale): Order
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout(['locale' => $locale]);
        $this->stripe->markSessionPaid($start->order->stripe_session_id);

        $this->webhook($this->completedEvent((string) $start->order->stripe_session_id))->assertOk();

        return $start->order->fresh();
    }

    private function tourNameFrom(OrderConfirmationMail $mail): string
    {
        return $mail->order->items->first()->departure->tour->translations
            ->firstWhere('idioma_codigo', 'es')->name;
    }

    private function fakeFailingMailer(): void
    {
        $manager = Mockery::mock(MailManager::class);
        $manager->shouldReceive('to')->andReturnSelf();
        $manager->shouldReceive('bcc')->andReturnSelf();
        $manager->shouldReceive('send')->andThrow(new RuntimeException('SMTP is down'));

        $this->app->instance('mail.manager', $manager);
        Facade::clearResolvedInstance('mail.manager');
    }
}
