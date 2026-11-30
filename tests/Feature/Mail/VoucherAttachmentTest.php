<?php

namespace Tests\Feature\Mail;

use App\Mail\OrderConfirmationMail;
use App\Mail\OrderMailer;
use App\Services\Voucher\VoucherPdf;
use Closure;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Log;
use Mockery\MockInterface;
use RuntimeException;

class VoucherAttachmentTest extends MailTestCase
{
    public function test_the_confirmation_email_has_exactly_one_voucher_pdf_attachment(): void
    {
        $order = $this->confirmedOrder('es');
        $mail = new OrderConfirmationMail($order);

        $attachments = $mail->attachments();

        $this->assertCount(1, $attachments);
        $this->assertSame('voucher-'.$order->booking_code.'.pdf', $attachments[0]->as);
        $this->assertSame('application/pdf', $attachments[0]->mime);

        $bytes = $attachments[0]->attachWith(
            fn (): null => null,
            fn (Closure $data): string => $data(),
        );

        $this->assertStringStartsWith('%PDF', $bytes);
    }

    public function test_the_attachment_is_built_in_the_order_locale(): void
    {
        $order = $this->confirmedOrder('en');
        app()->setLocale('es');

        $this->mock(VoucherPdf::class, function (MockInterface $mock) use ($order): void {
            $mock->shouldReceive('render')
                ->once()
                ->with($order, 'en')
                ->andReturn('%PDF-mock');
        });

        $mail = new OrderConfirmationMail($order);
        $attachments = $mail->attachments();

        $this->assertCount(1, $attachments);
        $this->assertSame(
            '%PDF-mock',
            $attachments[0]->attachWith(fn () => null, fn (Closure $data): string => $data()),
        );
    }

    public function test_the_email_text_mentions_the_voucher_and_keeps_the_booking_link(): void
    {
        $order = $this->confirmedOrder('es');
        $mail = new OrderConfirmationMail($order);
        $html = $mail->render();

        $this->assertStringContainsString('Adjuntamos tu voucher en PDF', $html);
        $this->assertStringContainsString($mail->confirmationUrl, $html);
    }

    public function test_the_email_is_still_sent_and_logged_when_the_pdf_fails(): void
    {
        $this->mock(VoucherPdf::class, function (MockInterface $mock): void {
            $mock->shouldReceive('render')->andThrow(new RuntimeException('PDF engine is down'));
        });

        Log::spy();

        config(['mail.from.address' => 'bookings@example.com']);

        $order = $this->confirmedOrder('es');
        $mailer = app(OrderMailer::class);

        $this->assertTrue($mailer->sendConfirmation($order));

        Log::shouldHaveReceived('error')
            ->withArgs(fn (string $message): bool => str_contains($message, 'voucher'))
            ->once();

        $transport = app('mailer')->getSymfonyTransport();

        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $this->assertCount(1, $transport->messages());

        $order->refresh();
        $this->assertNotNull($order->confirmation_email_sent_at);
        $this->assertSame(1, $order->confirmation_email_attempts);

        $this->assertFalse($mailer->sendConfirmation($order));
        $this->assertCount(1, $transport->messages());
    }

    public function test_a_failed_pdf_leaves_no_attachment_but_keeps_the_claim(): void
    {
        $this->mock(VoucherPdf::class, function (MockInterface $mock): void {
            $mock->shouldReceive('render')->andThrow(new RuntimeException('PDF engine is down'));
        });

        $order = $this->confirmedOrder('es');

        $this->assertSame([], (new OrderConfirmationMail($order))->attachments());
    }
}
