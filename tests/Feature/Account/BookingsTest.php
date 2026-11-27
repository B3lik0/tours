<?php

namespace Tests\Feature\Account;

use App\Models\Departure;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemLine;
use App\Models\ParticipantCategory;
use App\Models\Tour;
use App\Models\User;
use App\Services\Account\Bookings;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingsTest extends TestCase
{
    use RefreshDatabase;

    private Tour $tour;

    private ParticipantCategory $adult;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->tour = Tour::query()->where('slug', 'isla-mujeres-catamaran')->firstOrFail();
        $this->adult = $this->tour->categories()->where('is_reference_from', true)->firstOrFail();
    }

    public function test_a_customer_sees_only_their_own_bookings(): void
    {
        $ana = User::factory()->create(['email' => 'ana@example.com']);
        $beto = User::factory()->create(['email' => 'beto@example.com']);

        $anaOrder = $this->createBooking($ana, 'confirmada', now()->addDays(4));
        $betoOrder = $this->createBooking($beto, 'confirmada', now()->addDays(5));

        $this->actingAs($ana)
            ->get(route('account', ['locale' => 'es']))
            ->assertOk()
            ->assertSee($anaOrder->booking_code)
            ->assertDontSee($betoOrder->booking_code);
    }

    public function test_bookings_are_grouped_into_upcoming_past_and_cancelled(): void
    {
        $user = User::factory()->create();

        $upcoming = $this->createBooking($user, 'confirmada', now()->addDays(6));
        $past = $this->createBooking($user, 'confirmada', now()->subDays(6));
        $cancelled = $this->createBooking($user, 'cancelada', now()->addDays(3));

        $this->actingAs($user)
            ->get(route('account', ['locale' => 'es']))
            ->assertOk()
            ->assertSeeInOrder([
                __('account.bookings.upcoming', [], 'es'),
                $upcoming->booking_code,
                __('account.bookings.past', [], 'es'),
                $past->booking_code,
                __('account.bookings.cancelled', [], 'es'),
                $cancelled->booking_code,
            ]);
    }

    public function test_bookings_are_ordered_by_newest_departure_first(): void
    {
        $user = User::factory()->create();

        $older = $this->createBooking($user, 'confirmada', now()->addDays(2));
        $newer = $this->createBooking($user, 'confirmada', now()->addDays(9));

        $this->actingAs($user)
            ->get(route('account', ['locale' => 'es']))
            ->assertOk()
            ->assertSeeInOrder([$newer->booking_code, $older->booking_code]);
    }

    public function test_refunded_orders_are_shown_in_the_cancelled_group(): void
    {
        $user = User::factory()->create();
        $refunded = $this->createBooking($user, 'reembolsada', now()->subDays(3));

        $this->actingAs($user)
            ->get(route('account', ['locale' => 'es']))
            ->assertOk()
            ->assertSeeInOrder([
                __('account.bookings.cancelled', [], 'es'),
                $refunded->booking_code,
            ]);
    }

    public function test_pending_and_expired_orders_are_hidden(): void
    {
        $user = User::factory()->create();

        $pending = $this->createBooking($user, 'pendiente', now()->addDays(5));
        $expired = $this->createBooking($user, 'expirada', now()->subDays(5));
        $paidWithoutCapacity = $this->createBooking($user, 'pagada_sin_cupo', now()->addDays(7));

        $this->actingAs($user)
            ->get(route('account', ['locale' => 'es']))
            ->assertOk()
            ->assertDontSee($pending->booking_code)
            ->assertDontSee($expired->booking_code)
            ->assertSee($paidWithoutCapacity->booking_code);
    }

    public function test_bookings_are_paginated_ten_per_page(): void
    {
        $user = User::factory()->create();

        $orders = [];

        for ($day = 1; $day <= 11; $day++) {
            $orders[$day] = $this->createBooking($user, 'confirmada', now()->addDays($day));
        }

        // The newest ten departures are on page one; the oldest one is not.
        $firstPage = $this->actingAs($user)->get(route('account', ['locale' => 'es']));

        $firstPage->assertOk();

        for ($day = 2; $day <= 11; $day++) {
            $firstPage->assertSee($orders[$day]->booking_code);
        }

        $firstPage->assertDontSee($orders[1]->booking_code);

        $this->get(route('account', ['locale' => 'es', 'page' => 2]))
            ->assertOk()
            ->assertSee($orders[1]->booking_code);
    }

    public function test_guest_orders_are_linked_by_verified_email(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);

        $guestOrder = $this->createBooking($user, 'confirmada', now()->addDays(3), [
            'user_id' => null,
            'contact_email' => 'ANA@Example.com',
        ]);

        $this->actingAs($user)
            ->get(route('account', ['locale' => 'es']))
            ->assertOk()
            ->assertSee($guestOrder->booking_code);

        $this->assertSame($user->id, $guestOrder->fresh()->user_id);
    }

    public function test_guest_orders_are_not_linked_for_an_unverified_email(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'ana@example.com']);

        $guestOrder = $this->createBooking($user, 'confirmada', now()->addDays(3), [
            'user_id' => null,
        ]);

        $this->assertSame(0, Bookings::linkGuestOrders($user));
        $this->assertNull($guestOrder->fresh()->user_id);
    }

    public function test_orders_of_another_customer_are_never_reassigned(): void
    {
        $owner = User::factory()->create(['email' => 'owner@example.com']);
        $user = User::factory()->create(['email' => 'ana@example.com']);

        $order = $this->createBooking($owner, 'confirmada', now()->addDays(3), [
            'contact_email' => 'ana@example.com',
        ]);

        Bookings::linkGuestOrders($user);

        $this->assertSame($owner->id, $order->fresh()->user_id);
    }

    public function test_the_booking_detail_shows_the_ticket_for_the_owner(): void
    {
        $user = User::factory()->create();
        $order = $this->createBooking($user, 'confirmada', now()->addDays(4));

        $this->actingAs($user)
            ->get(route('account.booking', ['locale' => 'es', 'bookingCode' => $order->booking_code]))
            ->assertOk()
            ->assertSee($order->booking_code)
            ->assertSee('Isla Mujeres en catamarán')
            ->assertSee('Adulto (12+)')
            ->assertSee('3,000.00 MXN')
            ->assertSee(__('checkout.warnings_title', [], 'es'))
            ->assertSee('Las tarifas nacionales requieren presentar identificación oficial');
    }

    public function test_the_booking_detail_is_not_found_for_another_customer(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $order = $this->createBooking($owner, 'confirmada', now()->addDays(4));

        $this->actingAs($other)
            ->get(route('account.booking', ['locale' => 'es', 'bookingCode' => $order->booking_code]))
            ->assertNotFound();
    }

    public function test_the_booking_detail_is_not_found_for_an_unknown_code(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('account.booking', ['locale' => 'es', 'bookingCode' => 'UNKNOWN1']))
            ->assertNotFound();
    }

    public function test_guests_are_redirected_to_login_from_the_booking_detail(): void
    {
        $user = User::factory()->create();
        $order = $this->createBooking($user, 'confirmada', now()->addDays(4));

        $this->get(route('account.booking', ['locale' => 'es', 'bookingCode' => $order->booking_code]))
            ->assertRedirect(route('login', ['locale' => 'es']));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createBooking(User $user, string $state, CarbonInterface $startsAt, array $overrides = []): Order
    {
        $departure = Departure::query()->create([
            'tour_id' => $this->tour->id,
            'starts_at' => $startsAt,
            'capacity' => 20,
            'estado_codigo' => 'abierta',
        ]);

        $order = Order::query()->create(array_merge([
            'public_token' => Str::random(48),
            'booking_code' => 'BK'.Str::upper(Str::random(6)),
            'user_id' => $user->id,
            'contact_name' => $user->name,
            'contact_email' => $user->email,
            'contact_phone' => '+52 998 123 4567',
            'estado_codigo' => $state,
            'total' => 300000,
            'moneda_codigo' => 'MXN',
            'locale' => 'es',
            'terms_accepted_at' => now(),
        ], $overrides));

        $item = OrderItem::query()->create([
            'order_id' => $order->id,
            'departure_id' => $departure->id,
            'estado_codigo' => 'confirmado',
            'subtotal' => 300000,
        ]);

        OrderItemLine::query()->create([
            'order_item_id' => $item->id,
            'participant_category_id' => $this->adult->id,
            'name' => 'Adulto (12+)',
            'quantity' => 2,
            'base_price' => 150000,
            'public_price' => 150000,
            'fee_percentage_bp' => 0,
        ]);

        return $order->fresh();
    }
}
