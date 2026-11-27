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
        $this->assertStringContainsString('Confirmada', $html);
        $this->assertStringContainsString('America/Cancun', $html);
        $this->assertStringContainsString('Punto de encuentro', $html);
        $this->assertStringContainsString('Total', $html);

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
        $this->assertStringContainsString('View your booking', $html);
        $this->assertStringContainsString('Confirmed', $html);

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

    public function test_the_plain_text_alternative_contains_the_same_booking_facts(): void
    {
        $order = $this->confirmedOrder('en');
        $text = $this->renderText($order);

        $this->assertStringContainsString('Your booking is confirmed', $text);
        $this->assertStringContainsString('Booking code: '.$order->booking_code, $text);
        $this->assertStringContainsString('Isla Mujeres Catamaran', $text);
        $this->assertStringContainsString($this->expectedDate($order, 'en'), $text);
        $this->assertStringContainsString($this->expectedTime($order), $text);
        $this->assertStringContainsString('Adult (12+) × 1', $text);
        $this->assertStringContainsString('1,500.00 MXN', $text);
        $this->assertStringContainsString('Marina V Marina', $text);
        $this->assertStringContainsString($this->expectedConfirmationUrl($order, 'en'), $text);
    }

    public function test_the_confirmation_email_uses_only_inline_email_safe_markup(): void
    {
        $order = $this->confirmedOrder('es');
        $html = (new OrderConfirmationMail($order))->render();

        $this->assertStringContainsString('<table', $html);
        $this->assertStringNotContainsString('<style', $html);
        $this->assertStringNotContainsString('<link', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('@import', $html);

        preg_match_all('/(?:href|src)="(https?:\/\/[^"]+)"/i', $html, $matches);

        $this->assertNotEmpty($matches[1]);
        $appUrl = rtrim(url('/'), '/');

        foreach (array_unique($matches[1]) as $url) {
            $this->assertStringStartsWith($appUrl, $url);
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
        $departure = $order->items->first()->departure;
        $tour = $departure->tour;

        return $departure->starts_at->copy()
            ->setTimezone($tour->timezone)
            ->locale($locale)
            ->isoFormat('LL');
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
