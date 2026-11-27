<?php

namespace Tests\Feature\Calendar;

use App\Mail\OrderConfirmationMail;
use App\Models\Order;

class OrderConfirmationCalendarMailTest extends CalendarTestCase
{
    public function test_the_html_and_text_emails_offer_both_calendar_actions(): void
    {
        $order = $this->confirmedOrder();
        $mail = new OrderConfirmationMail($order);
        $html = $mail->render();
        $text = $this->renderText($order);

        $icsUrl = route('booking.calendar', ['locale' => 'es', 'token' => $order->public_token]);

        foreach ([$html, $text] as $body) {
            $this->assertStringContainsString('Añadir al calendario', $body);
            $this->assertStringContainsString('Google Calendar', $body);
            $this->assertStringContainsString('Apple Calendar / Outlook', $body);
            $this->assertStringContainsString('https://calendar.google.com/calendar/render', $body);
            $this->assertStringContainsString($icsUrl, $body);
            $this->assertStringContainsString($order->public_token, $body);
        }

        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringContainsString('<table', $html);
    }

    public function test_the_email_omits_the_calendar_block_for_a_pending_order(): void
    {
        $order = $this->pendingOrder();

        $html = (new OrderConfirmationMail($order))->render();

        $this->assertStringNotContainsString('Añadir al calendario', $html);
        $this->assertStringNotContainsString('calendar.google.com', $html);
        $this->assertStringNotContainsString('/calendar.ics', $html);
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
