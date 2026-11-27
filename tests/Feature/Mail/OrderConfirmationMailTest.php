<?php

namespace Tests\Feature\Mail;

use App\Mail\OrderConfirmationMail;
use App\Models\FeeAmortizationConfig;
use App\Models\Order;
use App\Models\TourWarning;
use App\Models\TourWarningTraduccion;
use App\Services\Format;

class OrderConfirmationMailTest extends MailTestCase
{
    public function test_the_confirmation_email_renders_the_spanish_content_with_public_prices(): void
    {
        FeeAmortizationConfig::query()
            ->where('moneda_codigo', 'MXN')
            ->update(['percentage_bp' => 1000]);

        $order = $this->confirmedOrder('es');
        $line = $order->lines()->sole();

        $this->assertSame(150000, $line->base_price);
        $this->assertSame(166667, $line->public_price);

        $mail = new OrderConfirmationMail($order);
        $html = $mail->render();

        $this->assertSame('es', $mail->locale);
        $this->assertSame('Tu reserva está confirmada: '.$order->booking_code, $mail->subjectLine);

        $this->assertStringContainsString($order->booking_code, $html);
        $this->assertStringContainsString('Isla Mujeres en catamarán', $html);
        $this->assertStringContainsString('Código de reserva', $html);
        $this->assertStringContainsString('1,666.67 MXN', $html);
        $this->assertStringContainsString('Adulto (12+) × 1', $html);
        $this->assertStringContainsString('Marina V Marina', $html);
        $this->assertStringContainsString('Llega 30 minutos antes', $html);
        $this->assertStringContainsString('Cancelación gratuita hasta 24 horas antes', $html);
        $this->assertStringContainsString('Las tarifas nacionales requieren presentar identificación oficial', $html);
        $this->assertStringContainsString($this->expectedDate($order, 'es'), $html);
        $this->assertStringContainsString($this->expectedTime($order), $html);
        $this->assertStringContainsString($this->expectedConfirmationUrl($order, 'es'), $html);

        $this->assertStringNotContainsString('1,500.00', $html);
        $this->assertStringNotContainsString('base_price', $html);
        $this->assertStringNotContainsString('fee_percentage', $html);
        $this->assertStringNotContainsString('Stripe', $html);
        $this->assertStringNotContainsString('stripe', $html);
        $this->assertStringNotContainsString('/checkout/success/'.$order->id.'"', $html);
    }

    public function test_the_confirmation_email_renders_english_for_an_english_order(): void
    {
        $order = $this->confirmedOrder('en');

        $mail = new OrderConfirmationMail($order);
        $html = $mail->render();

        $this->assertSame('en', $mail->locale);
        $this->assertSame('Your booking is confirmed: '.$order->booking_code, $mail->subjectLine);

        $this->assertStringContainsString('Your booking is confirmed', $html);
        $this->assertStringContainsString('Booking code', $html);
        $this->assertStringContainsString('Isla Mujeres Catamaran', $html);
        $this->assertStringContainsString('Adult (12+) × 1', $html);
        $this->assertStringContainsString('Marina V Marina', $html);
        $this->assertStringContainsString('Arrive 30 minutes before departure', $html);
        $this->assertStringContainsString('Free cancellation up to 24 hours before', $html);
        $this->assertStringContainsString('National rates require presenting official photo ID', $html);
        $this->assertStringContainsString($this->expectedDate($order, 'en'), $html);
        $this->assertStringContainsString('View your booking online', $html);

        $this->assertStringNotContainsString('Código de reserva', $html);
        $this->assertStringNotContainsString('Cancelación gratuita', $html);
    }

    public function test_the_confirmation_email_shows_informational_on_site_warning_amounts(): void
    {
        $order = $this->confirmedOrder('es');
        $tour = $order->items()->first()->departure->tour;

        $warning = TourWarning::query()->create([
            'tour_id' => $tour->id,
            'tipo_advertencia_codigo' => 'general',
            'amount' => 5000,
            'moneda_codigo' => 'MXN',
            'requires_acceptance' => false,
            'position' => 5,
        ]);

        TourWarningTraduccion::query()->create([
            'tour_warning_id' => $warning->id,
            'idioma_codigo' => 'es',
            'text' => 'La tarifa del muelle se paga en el sitio.',
        ]);

        TourWarningTraduccion::query()->create([
            'tour_warning_id' => $warning->id,
            'idioma_codigo' => 'en',
            'text' => 'The dock fee is paid on site.',
        ]);

        $html = (new OrderConfirmationMail($order->fresh()))->render();

        $this->assertStringContainsString('La tarifa del muelle se paga en el sitio.', $html);
        $this->assertStringContainsString('Costo adicional en el sitio: 50.00 MXN', $html);
    }

    public function test_the_confirmation_email_omits_the_warnings_section_when_the_tour_has_none(): void
    {
        $order = $this->confirmedOrder('es');
        $tour = $order->items()->first()->departure->tour;

        TourWarning::query()->where('tour_id', $tour->id)->delete();

        $esHtml = (new OrderConfirmationMail($order->fresh()))->render();
        $this->assertStringNotContainsString('Advertencias importantes', $esHtml);
        $this->assertStringNotContainsString('Las tarifas nacionales requieren presentar', $esHtml);

        $enOrder = $this->confirmedOrder('en');
        $enHtml = (new OrderConfirmationMail($enOrder->fresh()))->render();

        $this->assertStringNotContainsString('Important warnings', $enHtml);
        $this->assertStringNotContainsString('National rates require presenting', $enHtml);
    }

    public function test_the_plain_text_alternative_matches_the_order_language(): void
    {
        FeeAmortizationConfig::query()
            ->where('moneda_codigo', 'MXN')
            ->update(['percentage_bp' => 1000]);

        $esOrder = $this->confirmedOrder('es');
        $esText = $this->renderText($esOrder);

        $this->assertStringContainsString('Tu reserva está confirmada', $esText);
        $this->assertStringContainsString('Código de reserva: '.$esOrder->booking_code, $esText);
        $this->assertStringContainsString('Cancelación gratuita hasta 24 horas antes', $esText);
        $this->assertStringContainsString($this->expectedConfirmationUrl($esOrder, 'es'), $esText);
        $this->assertStringNotContainsString('1,500.00', $esText);
        $this->assertStringNotContainsString('base_price', $esText);
    }

    public function test_the_confirmation_link_uses_the_public_token_in_both_languages(): void
    {
        foreach (['es', 'en'] as $locale) {
            $order = $this->confirmedOrder($locale);
            $html = (new OrderConfirmationMail($order))->render();
            $url = $this->expectedConfirmationUrl($order, $locale);

            $this->assertStringContainsString($url, $html);
            $this->assertStringContainsString($order->public_token, $url);
            $this->assertStringNotContainsString('/checkout/success/'.$order->id.'"', $html);
        }
    }

    private function expectedConfirmationUrl(Order $order, string $locale): string
    {
        return route('checkout.success', [
            'locale' => $locale,
            'token' => $order->public_token,
        ]);
    }

    private function expectedDate(Order $order, string $locale): string
    {
        $current = app()->getLocale();
        app()->setLocale($locale);

        try {
            $departure = $order->items->first()->departure;
            $tour = $departure->tour;

            return Format::date($departure->starts_at, $tour->timezone);
        } finally {
            app()->setLocale($current);
        }
    }

    private function expectedTime(Order $order): string
    {
        $departure = $order->items->first()->departure;

        return Format::time($departure->starts_at, $departure->tour->timezone);
    }

    private function renderText(Order $order): string
    {
        $locale = app()->getLocale();

        app()->setLocale($order->locale);

        try {
            return view('emails.orders.confirmation-text', (new OrderConfirmationMail($order))->buildViewData())->render();
        } finally {
            app()->setLocale($locale);
        }
    }
}
