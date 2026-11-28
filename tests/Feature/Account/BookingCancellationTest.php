<?php

namespace Tests\Feature\Account;

use App\Livewire\Account\Booking;
use App\Mail\InternalItemCancelledMail;
use App\Models\AuditLog;
use App\Models\Departure;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Refund;
use App\Models\User;
use App\Services\Availability;
use App\Services\Currency;
use App\Services\Orders\CancellationException;
use App\Services\Orders\CancellationService;
use App\Services\Orders\CustomerCancellation;
use App\Services\Stripe\FakeStripeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Stripe\Exception\ApiConnectionException;
use Stripe\Exception\InvalidRequestException;
use Tests\Feature\Admin\Concerns\BuildsBookings;
use Tests\TestCase;

class BookingCancellationTest extends TestCase
{
    use BuildsBookings;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
        config(['mail.internal_to' => 'team@example.com']);
        Mail::fake();
        $this->stripe = app(FakeStripeGateway::class);
    }

    public function test_the_owner_cancels_outside_the_window_and_the_full_subtotal_is_refunded(): void
    {
        $user = User::factory()->create();
        [$order, $item, $departure] = $this->booking($user);

        $remainingBefore = Availability::remaining($departure);

        $component = Livewire::actingAs($user)
            ->test(Booking::class, ['locale' => 'es', 'bookingCode' => $order->booking_code]);

        $component
            ->call('openCancelModal', $item->id)
            ->assertSet('showCancelModal', true);

        $requestToken = $component->get('cancellationRequestToken');

        $component
            ->call('cancelItem', $item->id)
            ->assertSet('showCancelModal', false)
            ->assertSee(__('account.cancellation.success.refunded', [
                'amount' => Currency::format((int) $item->subtotal, 'MXN'),
            ], 'es'))
            ->assertDontSee(__('checkout.calendar.title', [], 'es'));

        $this->assertSame('cancelado', $item->fresh()->estado_codigo);
        $this->assertSame('cancelada', $order->fresh()->estado_codigo);

        $refund = Refund::query()->sole();

        $this->assertSame('completado', $refund->estado_codigo);
        $this->assertSame((int) $item->subtotal, (int) $refund->amount);
        $this->assertSame(
            'cancel-refund-'.$order->id.'-'.$item->id.'-'.substr(hash('sha256', $requestToken), 0, 32),
            $refund->idempotency_key,
        );

        $this->assertCount(1, $this->stripe->refunds);
        $this->assertSame((int) $item->subtotal, $this->stripe->refunds[0]['payload']['amount']);

        $this->assertSame($remainingBefore + 2, Availability::remaining($departure));

        $this->assertTrue(AuditLog::query()
            ->where('action', 'order.item.cancelled')
            ->where('entity_type', 'order')
            ->where('entity_id', $order->id)
            ->exists());

        $this->assertTrue(Mail::sent(\App\Mail\ItemCancelledMail::class)->first()->hasTo($order->contact_email));
    }

    public function test_double_submit_with_the_same_token_sends_one_refund_and_one_gateway_call(): void
    {
        $user = User::factory()->create();
        [$order, $item] = $this->booking($user);

        $component = Livewire::actingAs($user)
            ->test(Booking::class, ['locale' => 'es', 'bookingCode' => $order->booking_code]);

        $component->call('openCancelModal', $item->id);
        $component->call('cancelItem', $item->id);
        $component->call('cancelItem', $item->id);

        $this->assertSame(1, Refund::query()->count());
        $this->assertCount(1, $this->stripe->refunds);
        $this->assertSame('cancelado', $item->fresh()->estado_codigo);
    }

    public function test_the_order_only_becomes_cancelled_when_every_item_is_cancelled(): void
    {
        $user = User::factory()->create();
        $tour = $this->bookingTour();

        $order = $this->makeBookingOrder(['user_id' => $user->id, 'contact_email' => $user->email]);
        $firstItem = $this->addBookingItem($order, $this->bookingDeparture($tour, 0), $this->bookingCategory($tour));
        $secondItem = $this->addBookingItem($order, $this->bookingDeparture($tour, 1), $this->bookingCategory($tour));
        $this->addBookingPayment($order);

        $component = Livewire::actingAs($user)
            ->test(Booking::class, ['locale' => 'es', 'bookingCode' => $order->booking_code]);

        $component->call('openCancelModal', $firstItem->id)->call('cancelItem', $firstItem->id);

        $this->assertSame('confirmada', $order->fresh()->estado_codigo);
        $this->assertSame(1, Refund::query()->count());

        $component->call('openCancelModal', $secondItem->id)->call('cancelItem', $secondItem->id);

        $this->assertSame('cancelada', $order->fresh()->estado_codigo);
        $this->assertSame(2, Refund::query()->count());
    }

    public function test_an_item_from_another_order_cannot_be_cancelled_by_tampering_the_payload(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        [$ownerOrder, $ownerItem] = $this->booking($owner);
        [$attackerOrder] = $this->booking($attacker);

        $component = Livewire::actingAs($attacker)
            ->test(Booking::class, ['locale' => 'es', 'bookingCode' => $attackerOrder->booking_code]);

        $component->call('cancelItem', $ownerItem->id)->assertStatus(404);

        $this->assertSame('confirmado', $ownerItem->fresh()->estado_codigo);
        $this->assertSame('confirmada', $ownerOrder->fresh()->estado_codigo);
        $this->assertSame(0, Refund::query()->count());
    }

    public function test_the_booking_detail_is_not_found_for_another_customer(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        [$order] = $this->booking($owner);

        $this->actingAs($other)
            ->get(route('account.booking', ['locale' => 'es', 'bookingCode' => $order->booking_code]))
            ->assertNotFound();
    }

    public function test_a_guest_is_redirected_to_login_from_the_booking_detail(): void
    {
        $owner = User::factory()->create();
        [$order] = $this->booking($owner);

        $this->get(route('account.booking', ['locale' => 'es', 'bookingCode' => $order->booking_code]))
            ->assertRedirect(route('login', ['locale' => 'es']));
    }

    public function test_the_self_service_guard_rejects_a_stale_inside_window_cancellation_and_changes_nothing(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['rol_id' => 'admin', 'activo' => true]);
        [$order, $item] = $this->booking($user, [
            'departure' => $this->departureStartingAt(now()->addHours(2)),
        ]);

        $this->actingAs($admin);

        try {
            app(CancellationService::class)->cancelWithPolicy(
                $item,
                false,
                null,
                'customer_requested',
                'self-service-stale',
                customerSelfService: true,
            );
            $this->fail('Self-service inside the window should have been rejected.');
        } catch (CancellationException $exception) {
            $this->assertSame(__('admin.bookings.errors.within_window'), $exception->getMessage());
        }

        $this->assertSame('confirmado', $item->fresh()->estado_codigo);
        $this->assertSame('confirmada', $order->fresh()->estado_codigo);
        $this->assertSame(0, Refund::query()->count());
        $this->assertCount(0, $this->stripe->refunds);

        // The admin path keeps its partial-refund behaviour inside the window.
        app(CancellationService::class)->cancel($item->fresh(), false, 50000, 'Late cancellation', 'admin-path');

        $this->assertSame('cancelado', $item->fresh()->estado_codigo);
        $this->assertSame(50000, (int) Refund::query()->sole()->amount);
        $this->assertSame('cancelada', $order->fresh()->estado_codigo);
    }

    public function test_a_definite_stripe_rejection_keeps_the_cancellation_and_reports_a_review(): void
    {
        $user = User::factory()->create();
        [$order, $item] = $this->booking($user);

        $this->stripe->refundException = InvalidRequestException::factory('Card declined', 402);

        $component = Livewire::actingAs($user)
            ->test(Booking::class, ['locale' => 'es', 'bookingCode' => $order->booking_code]);

        $component->call('openCancelModal', $item->id);
        $component->call('cancelItem', $item->id)
            ->assertSee(__('account.cancellation.success.review', [], 'es'));

        $this->assertSame('cancelado', $item->fresh()->estado_codigo);
        $this->assertSame('cancelada', $order->fresh()->estado_codigo);
        $this->assertSame('fallido', Refund::query()->sole()->estado_codigo);

        $internal = Mail::sent(InternalItemCancelledMail::class)->first();

        $this->assertNotNull($internal);
        $this->assertTrue($internal->hasTo('team@example.com'));
        $this->assertStringContainsString(
            __('mail.internal_item_cancelled.refund_status.failed', [], 'es'),
            $internal->render(),
        );
    }

    public function test_an_unknown_stripe_outcome_leaves_the_refund_pending_and_reports_processing(): void
    {
        $user = User::factory()->create();
        [$order, $item] = $this->booking($user);

        $this->stripe->refundException = new ApiConnectionException('The request timed out.');

        $component = Livewire::actingAs($user)
            ->test(Booking::class, ['locale' => 'es', 'bookingCode' => $order->booking_code]);

        $component->call('openCancelModal', $item->id);
        $component->call('cancelItem', $item->id)
            ->assertSee(__('account.cancellation.success.processing', [], 'es'));

        $this->assertSame('cancelado', $item->fresh()->estado_codigo);
        $this->assertSame('pendiente', Refund::query()->sole()->estado_codigo);
        $this->assertCount(0, $this->stripe->refunds);
    }

    public function test_the_action_is_throttled_after_five_attempts_per_minute(): void
    {
        $user = User::factory()->create();
        [$order, $item] = $this->booking($user);

        $component = Livewire::actingAs($user)
            ->test(Booking::class, ['locale' => 'es', 'bookingCode' => $order->booking_code]);

        $component->call('openCancelModal', $item->id);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $component->call('cancelItem', $item->id);
        }

        $component->call('cancelItem', $item->id)
            ->assertSee(__('account.cancellation.errors.throttled', [], 'es'));

        $this->assertSame(1, Refund::query()->count());
        $this->assertCount(1, $this->stripe->refunds);
    }

    public function test_the_cancel_modal_markup_is_accessible_and_localized_in_spanish(): void
    {
        $user = User::factory()->create();
        [$order, $item] = $this->booking($user);

        $component = Livewire::actingAs($user)
            ->test(Booking::class, ['locale' => 'es', 'bookingCode' => $order->booking_code]);

        $component->call('openCancelModal', $item->id)
            ->assertSeeHtml('role="dialog"')
            ->assertSeeHtml('aria-modal="true"')
            ->assertSeeHtml('aria-labelledby="cancel-dialog-title"')
            ->assertSeeHtml('aria-describedby="cancel-dialog-description cancel-dialog-refund-note"')
            ->assertSee(Currency::format((int) $item->subtotal, 'MXN'))
            ->assertSee('5 a 10 días hábiles')
            ->assertSee('Confirmar cancelación')
            ->assertSee('Volver');
    }

    public function test_the_cancel_modal_markup_is_localized_in_english(): void
    {
        $user = User::factory()->create();
        [$order, $item] = $this->booking($user, ['locale' => 'en']);

        $component = Livewire::actingAs($user)
            ->test(Booking::class, ['locale' => 'en', 'bookingCode' => $order->booking_code]);

        $component->call('openCancelModal', $item->id)
            ->assertSeeHtml('role="dialog"')
            ->assertSee(Currency::format((int) $item->subtotal, 'MXN'))
            ->assertSee('5 to 10 business days')
            ->assertSee('Confirm cancellation')
            ->assertSee('Back');
    }

    public function test_inside_the_window_the_card_explains_the_limit_and_links_to_contact(): void
    {
        $user = User::factory()->create();
        [$order] = $this->booking($user, [
            'departure' => $this->departureStartingAt(now()->addHours(2)),
        ]);

        $this->actingAs($user)
            ->get(route('account.booking', ['locale' => 'es', 'bookingCode' => $order->booking_code]))
            ->assertOk()
            ->assertSee(__('account.cancellation.title', [], 'es'))
            ->assertSee('faltan menos de 24 horas')
            ->assertSee(route('contact', ['locale' => 'es']))
            ->assertDontSee(__('account.cancellation.confirm', [], 'es'));
    }

    public function test_a_page_that_went_inside_the_window_reports_the_reason_and_changes_nothing(): void
    {
        $user = User::factory()->create();
        [$order, $item, $departure] = $this->booking($user);

        $component = Livewire::actingAs($user)
            ->test(Booking::class, ['locale' => 'es', 'bookingCode' => $order->booking_code]);

        $component->call('openCancelModal', $item->id)->assertSet('showCancelModal', true);

        Departure::query()->whereKey($departure->id)->update(['starts_at' => now()->addHours(2)]);

        $component
            ->call('cancelItem', $item->id)
            ->assertSet('showCancelModal', false)
            ->assertSee(__('account.cancellation.reasons.'.CustomerCancellation::WITHIN_WINDOW, [], 'es'));

        $this->assertSame('confirmado', $item->fresh()->estado_codigo);
        $this->assertSame(0, Refund::query()->count());
    }

    public function test_opening_the_modal_for_an_ineligible_item_reports_the_reason_without_opening(): void
    {
        $user = User::factory()->create();
        [$order, $item] = $this->booking($user, [
            'departure' => $this->departureStartingAt(now()->addHours(2)),
        ]);

        Livewire::actingAs($user)
            ->test(Booking::class, ['locale' => 'es', 'bookingCode' => $order->booking_code])
            ->call('openCancelModal', $item->id)
            ->assertSet('showCancelModal', false)
            ->assertSee(__('account.cancellation.reasons.'.CustomerCancellation::WITHIN_WINDOW, [], 'es'));
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{0: Order, 1: OrderItem, 2: Departure}
     */
    private function booking(User $owner, array $options = []): array
    {
        $tour = $this->bookingTour();
        $departure = $options['departure'] ?? $this->bookingDeparture($tour);

        $order = $this->makeBookingOrder([
            'user_id' => $owner->id,
            'contact_name' => $owner->name,
            'contact_email' => $owner->email,
            'estado_codigo' => $options['orderState'] ?? 'confirmada',
            'locale' => $options['locale'] ?? 'es',
        ]);

        $item = $this->addBookingItem(
            $order,
            $departure,
            $this->bookingCategory($tour),
            2,
            $options['itemState'] ?? 'confirmado',
        );

        if ($options['payment'] ?? true) {
            $this->addBookingPayment($order);
        }

        return [$order->refresh(), $item->refresh(), $departure];
    }

    private function departureStartingAt(\DateTimeInterface $startsAt): Departure
    {
        return Departure::query()->create([
            'tour_id' => $this->bookingTour()->id,
            'starts_at' => $startsAt,
            'capacity' => 20,
            'estado_codigo' => 'abierta',
        ]);
    }
}
