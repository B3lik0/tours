<?php

namespace Tests\Feature\Checkout;

use App\Models\Departure;
use App\Models\FeeAmortizationConfig;
use App\Models\Order;
use App\Services\Cart;
use App\Services\Checkout\TicketData;
use App\Services\Currency;
use Carbon\CarbonImmutable;

class TicketDataTest extends CheckoutTestCase
{
    public function test_the_ticket_from_an_order_lists_every_departure_in_the_tour_timezone(): void
    {
        $first = $this->departure();
        $tour = $first->tour;

        $first->update(['starts_at' => CarbonImmutable::parse('2027-01-15 15:30:00', 'UTC')]);
        $second = Departure::query()->create([
            'tour_id' => $tour->id,
            'starts_at' => CarbonImmutable::parse('2027-01-16 01:00:00', 'UTC'),
            'capacity' => 20,
            'estado_codigo' => 'abierta',
        ]);

        $adult = $this->adult($tour);
        $this->addCart($first, [$adult->id => 2]);
        $this->addCart($second, [$adult->id => 1]);

        $start = $this->startCheckout(['locale' => 'en']);
        $ticket = TicketData::fromOrder($start->order->fresh());

        $this->assertSame('en', $ticket->locale);
        $this->assertSame('pendiente', $ticket->statusKey);
        $this->assertSame('Awaiting payment', $ticket->statusLabel);
        $this->assertSame('amber', $ticket->statusTone);
        $this->assertSame($start->order->booking_code, $ticket->bookingCode);
        $this->assertCount(2, $ticket->groups);

        $this->assertSame('January 15, 2027', $ticket->groups[0]['date']);
        $this->assertSame('10:30', $ticket->groups[0]['time']);
        $this->assertSame('America/Cancun', $ticket->groups[0]['timezone']);
        $this->assertSame('2027-01-15T10:30:00-05:00', $ticket->groups[0]['starts_at']);
        $this->assertSame(2, $ticket->groups[0]['participants'][0]['quantity']);
        $this->assertSame(300000, $ticket->groups[0]['participants'][0]['subtotal']);

        // 01:00 UTC is still the previous afternoon in Cancún.
        $this->assertSame('January 15, 2027', $ticket->groups[1]['date']);
        $this->assertSame('20:00', $ticket->groups[1]['time']);
        $this->assertSame(1, $ticket->groups[1]['participants'][0]['quantity']);
        $this->assertSame(150000, $ticket->groups[1]['participants'][0]['subtotal']);

        $this->assertSame(450000, $ticket->total);
    }

    public function test_the_ticket_from_an_order_uses_the_public_price(): void
    {
        FeeAmortizationConfig::query()
            ->where('moneda_codigo', 'MXN')
            ->update(['percentage_bp' => 1000]);

        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $ticket = TicketData::fromOrder($start->order->fresh());

        $this->assertSame(166667, $ticket->groups[0]['participants'][0]['subtotal']);
        $this->assertSame(166667, $ticket->total);
        $this->assertSame('MXN', $ticket->currency);
    }

    public function test_the_ticket_from_a_cart_matches_the_cart_summary(): void
    {
        $first = $this->departure();
        $tour = $first->tour;
        $second = Departure::query()->create([
            'tour_id' => $tour->id,
            'starts_at' => CarbonImmutable::now($tour->timezone)->addDays(3)->setTime(9, 0),
            'capacity' => 20,
            'estado_codigo' => 'abierta',
        ]);

        $adult = $this->adult($tour);
        $this->addCart($first, [$adult->id => 2]);
        $this->addCart($second, [$adult->id => 1]);

        $cart = app(Cart::class)->summary(Currency::current());
        $ticket = TicketData::fromCart($cart, 'Ana Preview', 'ana@example.com');

        $this->assertNull($ticket->bookingCode);
        $this->assertSame('pendiente', $ticket->statusKey);
        $this->assertSame('Pendiente de pago', $ticket->statusLabel);
        $this->assertSame('amber', $ticket->statusTone);
        $this->assertSame('MXN', $ticket->currency);
        $this->assertSame($cart['total'], $ticket->total);
        $this->assertSame(450000, $ticket->total);
        $this->assertSame('Ana Preview', $ticket->contactName);
        $this->assertSame('ana@example.com', $ticket->contactEmail);
        $this->assertCount(2, $ticket->groups);
        $this->assertSame('Adulto (12+)', $ticket->groups[0]['participants'][0]['name']);
        $this->assertSame(2, $ticket->groups[0]['participants'][0]['quantity']);
        $this->assertSame(300000, $ticket->groups[0]['participants'][0]['subtotal']);
        $this->assertSame('Marina V Marina, km 5.5 de la Zona Hotelera, Cancún.', $ticket->groups[0]['meeting_point']);
    }

    public function test_the_ticket_maps_order_states_to_translated_chips_and_tones(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $order = $start->order->fresh();

        $expected = [
            'pendiente' => ['Pendiente de pago', 'amber'],
            'confirmada' => ['Confirmada', 'green'],
            'expirada' => ['Expirada', 'slate'],
            'pagada_sin_cupo' => ['Pagada sin cupo', 'red'],
            'reembolsada' => ['Reembolsada', 'slate'],
            'cancelada' => ['Cancelada', 'red'],
        ];

        foreach ($expected as $state => [$label, $tone]) {
            Order::query()->whereKey($order->id)->update(['estado_codigo' => $state]);

            $ticket = TicketData::fromOrder($order->fresh());

            $this->assertSame($state, $ticket->statusKey);
            $this->assertSame($label, $ticket->statusLabel);
            $this->assertSame($tone, $ticket->statusTone);
        }
    }

    public function test_the_ticket_groups_the_tour_warnings_with_the_order_locale(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout(['locale' => 'en']);
        $ticket = TicketData::fromOrder($start->order->fresh());

        $this->assertCount(1, $ticket->warningGroups);
        $this->assertSame('Isla Mujeres Catamaran', $ticket->warningGroups[0]['tour_name']);
        $this->assertSame(
            'National rates require presenting official photo ID (INE or passport) at boarding.',
            $ticket->warningGroups[0]['warnings'][0]['text'],
        );
        $this->assertNull($ticket->warningGroups[0]['warnings'][0]['amount']);
    }
}
