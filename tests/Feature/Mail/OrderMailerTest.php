<?php

namespace Tests\Feature\Mail;

use App\Listeners\SendLatePaymentEmail;
use App\Listeners\SendOrderConfirmedEmails;
use App\Mail\InternalNewBookingMail;
use App\Mail\LatePaymentNoCapacityMail;
use App\Mail\OrderConfirmationMail;
use App\Mail\OrderMailer;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Mockery;
use RuntimeException;

class OrderMailerTest extends MailTestCase
{
    public function test_the_confirmation_email_is_sent_once_and_marked(): void
    {
        Mail::fake();

        $order = $this->confirmedOrder('es');
        $mailer = app(OrderMailer::class);

        $this->assertTrue($mailer->sendConfirmation($order));

        $sent = Mail::sent(OrderConfirmationMail::class);
        $this->assertCount(1, $sent);

        /** @var OrderConfirmationMail $mail */
        $mail = $sent->first();
        $this->assertTrue($mail->hasTo('ana@example.com'));
        $this->assertSame('es', $mail->locale);
        $this->assertSame('Tu reserva está confirmada: '.$order->booking_code, $mail->subjectLine);

        $order->refresh();
        $this->assertNotNull($order->confirmation_email_sent_at);
        $this->assertSame(1, $order->confirmation_email_attempts);

        $this->assertFalse($mailer->sendConfirmation($order));
        $this->assertCount(1, Mail::sent(OrderConfirmationMail::class));
    }

    public function test_the_confirmation_email_uses_the_order_locale_even_when_the_request_locale_differs(): void
    {
        Mail::fake();

        $order = $this->confirmedOrder('en');
        app()->setLocale('es');

        $this->assertSame('en', $order->locale);

        $this->assertTrue(app(OrderMailer::class)->sendConfirmation($order));

        /** @var OrderConfirmationMail $mail */
        $mail = Mail::sent(OrderConfirmationMail::class)->first();

        $this->assertSame('en', $mail->locale);
        $this->assertSame('Your booking is confirmed: '.$order->booking_code, $mail->subjectLine);
        $this->assertStringContainsString('Your booking is confirmed', $mail->render());
    }

    public function test_a_failed_confirmation_send_leaves_the_order_retryable(): void
    {
        $this->fakeFailingMailer();

        $order = $this->confirmedOrder('es');
        $mailer = app(OrderMailer::class);

        $this->assertFalse($mailer->sendConfirmation($order));

        $order->refresh();
        $this->assertNull($order->confirmation_email_sent_at);
        $this->assertSame(1, $order->confirmation_email_attempts);
        $this->assertNotNull($order->confirmation_email_last_attempt_at);

        $this->travel(2)->minutes();

        $this->assertFalse($mailer->sendConfirmation($order));
        $this->assertSame(2, $order->fresh()->confirmation_email_attempts);
        $this->assertNull($order->fresh()->confirmation_email_sent_at);
    }

    public function test_the_internal_notice_is_sent_to_the_configured_mailbox_once(): void
    {
        Mail::fake();

        $order = $this->confirmedOrder('es');
        $mailer = app(OrderMailer::class);

        $this->assertTrue($mailer->sendInternalNotice($order));

        $sent = Mail::sent(InternalNewBookingMail::class);
        $this->assertCount(1, $sent);
        $this->assertTrue($sent->first()->hasTo('team@example.com'));
        $this->assertSame('Nueva reserva: '.$order->booking_code, $sent->first()->subjectLine);

        $html = $sent->first()->render();
        $this->assertStringContainsString($order->booking_code, $html);
        $this->assertStringContainsString('Ana Traveler', $html);
        $this->assertStringContainsString('ana@example.com', $html);
        $this->assertStringContainsString('+52 998 123 4567', $html);
        $this->assertStringContainsString('Isla Mujeres en catamarán', $html);
        $this->assertStringContainsString('Adulto (12+) × 1', $html);
        $this->assertStringContainsString('1,500.00 MXN', $html);
        $this->assertStringContainsString('/admin/orders/'.$order->id, $html);

        $order->refresh();
        $this->assertNotNull($order->internal_notice_sent_at);

        $this->assertFalse($mailer->sendInternalNotice($order));
        $this->assertCount(1, Mail::sent(InternalNewBookingMail::class));
    }

    public function test_the_internal_notice_is_skipped_and_logged_when_the_mailbox_is_not_configured(): void
    {
        Mail::fake();
        Log::spy();
        config(['mail.internal_to' => '']);

        $order = $this->confirmedOrder('es');

        $this->assertFalse(app(OrderMailer::class)->sendInternalNotice($order));
        Mail::assertNothingSent();
        $this->assertNull($order->fresh()->internal_notice_sent_at);

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message) => str_contains($message, 'MAIL_INTERNAL_TO'))
            ->once();
    }

    public function test_the_internal_notice_failure_does_not_block_the_confirmation_email(): void
    {
        $this->fakeMailerFailingOn(InternalNewBookingMail::class);

        $order = $this->confirmedOrder('es');
        $mailer = app(OrderMailer::class);

        $this->assertTrue($mailer->sendConfirmation($order));
        $this->assertFalse($mailer->sendInternalNotice($order));

        $order->refresh();
        $this->assertNotNull($order->confirmation_email_sent_at);
        $this->assertNull($order->internal_notice_sent_at);
    }

    public function test_the_confirmation_failure_does_not_block_the_internal_notice(): void
    {
        $this->fakeMailerFailingOn(OrderConfirmationMail::class);

        $order = $this->confirmedOrder('es');
        $mailer = app(OrderMailer::class);

        $this->assertFalse($mailer->sendConfirmation($order));
        $this->assertTrue($mailer->sendInternalNotice($order));

        $order->refresh();
        $this->assertNull($order->confirmation_email_sent_at);
        $this->assertNotNull($order->internal_notice_sent_at);
    }

    public function test_the_late_payment_email_goes_to_the_traveler_with_the_internal_copy(): void
    {
        Mail::fake();

        $order = $this->latePaymentOrder('es');
        $mailer = app(OrderMailer::class);

        $this->assertTrue($mailer->sendLatePayment($order));

        $sent = Mail::sent(LatePaymentNoCapacityMail::class);
        $this->assertCount(1, $sent);

        /** @var LatePaymentNoCapacityMail $mail */
        $mail = $sent->first();
        $this->assertTrue($mail->hasTo('ana@example.com'));
        $this->assertTrue($mail->hasBcc('team@example.com'));
        $this->assertSame('es', $mail->locale);
        $this->assertSame('Aviso sobre tu pago: '.$order->booking_code, $mail->subjectLine);

        $html = $mail->render();
        $this->assertStringContainsString('5 a 10 días hábiles', $html);
        $this->assertStringContainsString('1,500.00 MXN', $html);
        $this->assertStringContainsString('reembolso completo', $html);
        $this->assertStringContainsString($order->booking_code, $html);
        $this->assertStringContainsString('Ana Traveler', $html);

        $order->refresh();
        $this->assertNotNull($order->late_payment_email_sent_at);
        $this->assertFalse($mailer->sendLatePayment($order));
        $this->assertCount(1, Mail::sent(LatePaymentNoCapacityMail::class));
    }

    public function test_a_failed_late_payment_send_stays_retryable(): void
    {
        $this->fakeFailingMailer();

        $order = $this->latePaymentOrder('es');
        $mailer = app(OrderMailer::class);

        $this->assertFalse($mailer->sendLatePayment($order));
        $this->assertNull($order->fresh()->late_payment_email_sent_at);
    }

    public function test_the_listeners_run_after_commit(): void
    {
        $this->assertInstanceOf(ShouldHandleEventsAfterCommit::class, app(SendOrderConfirmedEmails::class));
        $this->assertInstanceOf(ShouldHandleEventsAfterCommit::class, app(SendLatePaymentEmail::class));
    }

    private function fakeMailerFailingOn(string $mailableClass): void
    {
        $manager = Mockery::mock(MailManager::class);
        $manager->shouldReceive('to')->andReturnSelf();
        $manager->shouldReceive('bcc')->andReturnSelf();
        $manager->shouldReceive('send')->andReturnUsing(function ($mailable) use ($mailableClass) {
            if ($mailable instanceof $mailableClass) {
                throw new RuntimeException('SMTP is down');
            }
        });

        $this->app->instance('mail.manager', $manager);
        Facade::clearResolvedInstance('mail.manager');
    }
}
