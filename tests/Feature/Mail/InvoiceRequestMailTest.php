<?php

namespace Tests\Feature\Mail;

use App\Mail\InvoiceRequestMail;
use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Services\Currency;
use App\Services\Invoice\InvoiceRequestData;
use App\Services\TourContent;
use Tests\Feature\Checkout\Concerns\BuildsVoucherOrders;

class InvoiceRequestMailTest extends MailTestCase
{
    use BuildsVoucherOrders;

    public function test_the_invoice_request_mail_carries_the_booking_and_fiscal_data(): void
    {
        $order = $this->voucherOrder('es');
        $data = $this->invoiceData();
        $mail = new InvoiceRequestMail($order, $data);

        $html = $mail->render();
        $text = $this->renderText($mail);

        $this->assertSame('es', $mail->locale);
        $this->assertSame('Solicitud de factura: '.$order->booking_code, $mail->subjectLine);
        $this->assertTrue($mail->hasReplyTo('factura@example.com'));

        foreach ([$html, $text] as $body) {
            $this->assertStringContainsString($order->booking_code, $body);
            $this->assertStringContainsString($this->tourName($order, 'es'), $body);
            $this->assertStringContainsString($this->bookingDate($order, 'es'), $body);
            $this->assertStringContainsString(Currency::format((int) $order->total, (string) $order->moneda_codigo), $body);
            $this->assertStringContainsString($order->contact_name, $body);
            $this->assertStringContainsString($order->contact_email, $body);
            $this->assertStringContainsString('Facturacion L10 SA de CV', $body);
            $this->assertStringContainsString('FDL010101AB1', $body);
            $this->assertStringContainsString('601', $body);
            $this->assertStringContainsString('General de Ley Personas Morales', $body);
            $this->assertStringContainsString('77500', $body);
            $this->assertStringContainsString('G03', $body);
            $this->assertStringContainsString('Gastos en general', $body);
            $this->assertStringContainsString('factura@example.com', $body);
        }
    }

    public function test_the_invoice_request_mail_renders_english_for_an_english_order(): void
    {
        $order = $this->voucherOrder('en');
        $mail = new InvoiceRequestMail($order, $this->invoiceData());

        $html = $mail->render();

        $this->assertSame('en', $mail->locale);
        $this->assertSame('Invoice request: '.$order->booking_code, $mail->subjectLine);

        $this->assertStringContainsString('Invoice request', $html);
        $this->assertStringContainsString('Legal name', $html);
        $this->assertStringContainsString('RFC (tax ID)', $html);
        $this->assertStringContainsString('Tax regime', $html);
        $this->assertStringContainsString('Fiscal postal code', $html);
        $this->assertStringContainsString('CFDI use', $html);
        $this->assertStringContainsString('Email to receive the invoice', $html);
        $this->assertStringContainsString('General de Ley Personas Morales', $html);

        $this->assertStringNotContainsString('Solicitud de factura', $html);
        $this->assertStringNotContainsString('Régimen fiscal', $html);
    }

    public function test_the_order_confirmation_email_links_to_the_invoice_form_in_both_languages(): void
    {
        foreach (['es', 'en'] as $locale) {
            $order = $this->confirmedOrder($locale);
            $url = route('booking.invoice', ['locale' => $locale, 'token' => $order->public_token]);

            $html = (new OrderConfirmationMail($order))->render();
            $text = $this->renderTextFor(
                'emails.orders.confirmation-text',
                (new OrderConfirmationMail($order))->buildViewData(),
                $locale,
            );

            $this->assertStringContainsString($url, $html);
            $this->assertStringContainsString($url, $text);
            $this->assertStringContainsString($order->public_token, $url);
            $this->assertStringNotContainsString('/booking/'.$order->id.'/invoice', $html);
        }
    }

    private function invoiceData(): InvoiceRequestData
    {
        return new InvoiceRequestData(
            legalName: 'Facturacion L10 SA de CV',
            rfc: 'FDL010101AB1',
            taxRegimeCode: '601',
            postalCode: '77500',
            cfdiUseCode: 'G03',
            email: 'factura@example.com',
        );
    }

    private function renderText(InvoiceRequestMail $mail): string
    {
        return $this->renderTextFor(
            'emails.orders.invoice-request-text',
            $mail->buildViewData(),
            (string) $mail->locale,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function renderTextFor(string $view, array $data, string $locale): string
    {
        $previous = app()->getLocale();

        app()->setLocale($locale);

        try {
            return view($view, $data)->render();
        } finally {
            app()->setLocale($previous);
        }
    }

    private function tourName(Order $order, string $locale): string
    {
        $tour = $order->items->first()->departure->tour;

        return TourContent::field($tour, 'name', $locale) ?? $tour->slug;
    }

    private function bookingDate(Order $order, string $locale): string
    {
        $departure = $order->items->first()->departure;

        return $departure->starts_at->copy()
            ->setTimezone($departure->tour->timezone)
            ->locale($locale)
            ->isoFormat('LL');
    }
}
