<?php

namespace Tests\Feature\Account;

use App\Models\Order;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Admin\Concerns\BuildsBookings;
use Tests\TestCase;

class VoucherActionTest extends TestCase
{
    use BuildsBookings;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_the_booking_detail_offers_the_voucher_above_the_calendar_card(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user);

        $html = $this->actingAs($user)
            ->get(route('account.booking', ['locale' => 'es', 'bookingCode' => $order->booking_code]))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Descargar voucher (PDF)', $html);
        $this->assertStringContainsString(
            route('booking.voucher', ['locale' => 'es', 'token' => $order->public_token]),
            $html,
        );
        $this->assertStringContainsString(
            'aria-label="Descargar en PDF el voucher de la reserva '.$order->booking_code.'"',
            $html,
        );

        $voucher = strpos($html, 'Descargar voucher (PDF)');
        $calendar = strpos($html, 'Añadir al calendario');

        $this->assertNotFalse($voucher);
        $this->assertNotFalse($calendar);
        $this->assertLessThan($calendar, $voucher);
    }

    public function test_the_voucher_action_is_available_for_a_past_confirmed_booking(): void
    {
        $user = User::factory()->create();
        [$order, $item] = $this->orderAndItemFor($user);

        $item->departure->update(['starts_at' => CarbonImmutable::now()->subDay()]);

        $this->actingAs($user)
            ->get(route('account.booking', ['locale' => 'es', 'bookingCode' => $order->booking_code]))
            ->assertOk()
            ->assertSee('Descargar voucher (PDF)')
            ->assertDontSee('Añadir al calendario');
    }

    public function test_the_voucher_action_is_absent_for_pending_and_fully_cancelled_orders(): void
    {
        $user = User::factory()->create();

        $pending = $this->orderFor($user, orderState: 'pendiente', itemState: 'pendiente');
        $cancelled = $this->orderFor($user, orderState: 'cancelada', itemState: 'cancelado');

        $this->actingAs($user)
            ->get(route('account.booking', ['locale' => 'es', 'bookingCode' => $pending->booking_code]))
            ->assertOk()
            ->assertDontSee('Descargar voucher (PDF)');

        $this->actingAs($user)
            ->get(route('account.booking', ['locale' => 'es', 'bookingCode' => $cancelled->booking_code]))
            ->assertOk()
            ->assertDontSee('Descargar voucher (PDF)');
    }

    public function test_the_voucher_action_is_absent_when_every_item_of_a_confirmed_order_is_cancelled(): void
    {
        $user = User::factory()->create();
        $order = $this->orderFor($user, itemState: 'cancelado');

        $this->actingAs($user)
            ->get(route('account.booking', ['locale' => 'es', 'bookingCode' => $order->booking_code]))
            ->assertOk()
            ->assertDontSee('Descargar voucher (PDF)');
    }

    private function orderFor(
        User $user,
        string $orderState = 'confirmada',
        string $itemState = 'confirmado',
    ): Order {
        return $this->orderAndItemFor($user, $orderState, $itemState)[0];
    }

    /**
     * @return array{0: Order, 1: \App\Models\OrderItem}
     */
    private function orderAndItemFor(
        User $user,
        string $orderState = 'confirmada',
        string $itemState = 'confirmado',
    ): array {
        $tour = $this->bookingTour();
        $order = $this->makeBookingOrder([
            'user_id' => $user->id,
            'contact_email' => $user->email,
            'estado_codigo' => $orderState,
        ]);
        $item = $this->addBookingItem(
            $order,
            $this->bookingDeparture($tour),
            $this->bookingCategory($tour),
            1,
            $itemState,
        );

        return [$order->refresh(), $item->refresh()];
    }
}
