<?php

namespace Tests\Feature\Checkout;

use App\Events\OrderConfirmed;
use App\Livewire\Checkout\Page;
use App\Models\AnalyticsEvent;
use App\Models\Tour;
use App\Services\Analytics\Analytics;
use App\Services\Cart;
use App\Services\Checkout\CheckoutWarnings;
use App\Services\Currency;
use Livewire\Livewire;

class AnalyticsCheckoutTest extends CheckoutTestCase
{
    public function test_checkout_start_is_recorded_only_after_a_successful_start(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $required = CheckoutWarnings::requiredKeys(
            app(Cart::class)->summary(Currency::current())['lines']
        );

        Livewire::test(Page::class)
            ->set('name', '')
            ->set('email', 'ana@example.com')
            ->set('phone', '+52 998 123 4567')
            ->set('terms', true)
            ->set('acceptedWarnings', $required)
            ->call('submit')
            ->assertHasErrors(['name']);

        $this->assertSame(0, AnalyticsEvent::query()->count());

        $this->stripe->failCreateSession = true;

        Livewire::test(Page::class)
            ->set('name', 'Ana Traveler')
            ->set('email', 'ana@example.com')
            ->set('phone', '+52 998 123 4567')
            ->set('terms', true)
            ->set('acceptedWarnings', $required)
            ->call('submit')
            ->assertHasErrors(['checkout']);

        $this->assertSame(0, AnalyticsEvent::query()->count());

        $this->stripe->failCreateSession = false;

        Livewire::test(Page::class)
            ->set('name', 'Ana Traveler')
            ->set('email', 'ana@example.com')
            ->set('phone', '+52 998 123 4567')
            ->set('terms', true)
            ->set('acceptedWarnings', $required)
            ->call('submit')
            ->assertHasNoErrors();

        $event = AnalyticsEvent::query()->sole();

        $this->assertSame(Analytics::CHECKOUT_START, $event->tipo_evento_codigo);
        $this->assertSame($departure->tour_id, $event->tour_id);
        $this->assertSame('es', $event->locale);
        $this->assertSame('MXN', $event->moneda_codigo);
        $this->assertNull($event->order_id);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $event->visitor_hash);
    }

    public function test_payment_completed_is_recorded_once_from_the_webhook_path(): void
    {
        $departure = $this->departure();
        $adult = $this->adult($departure->tour);
        $this->addCart($departure, [$adult->id => 1]);

        $start = $this->startCheckout();
        $this->stripe->markSessionPaid($start->order->stripe_session_id);

        $this->webhook($this->completedEvent($start->order->stripe_session_id))->assertOk();

        $event = AnalyticsEvent::query()
            ->where('tipo_evento_codigo', Analytics::PAYMENT_COMPLETED)
            ->sole();

        $this->assertSame($start->order->id, $event->order_id);
        $this->assertSame($departure->tour_id, $event->tour_id);
        $this->assertSame('es', $event->locale);
        $this->assertSame('MXN', $event->moneda_codigo);
        $this->assertSame(
            hash_hmac('sha256', 'order:'.$start->order->id, (string) config('app.key')),
            $event->visitor_hash
        );

        $this->webhook($this->completedEvent($start->order->stripe_session_id))->assertOk();
        event(new OrderConfirmed($start->order->fresh()));

        $this->assertSame(
            1,
            AnalyticsEvent::query()->where('tipo_evento_codigo', Analytics::PAYMENT_COMPLETED)->count()
        );
    }

    public function test_prune_deletes_events_older_than_400_days_in_chunks(): void
    {
        $tour = $this->tour();

        $old = $this->event(Analytics::TOUR_VIEW, $tour, now()->subDays(401));
        $edge = $this->event(Analytics::TOUR_VIEW, $tour, now()->subDays(400)->subMinute());
        $recent = $this->event(Analytics::TOUR_VIEW, $tour, now()->subDays(399));

        $this->artisan('analytics:prune')->assertSuccessful();

        $this->assertDatabaseMissing('analytics_event', ['id' => $old->id]);
        $this->assertDatabaseMissing('analytics_event', ['id' => $edge->id]);
        $this->assertDatabaseHas('analytics_event', ['id' => $recent->id]);
    }

    private function event(string $type, Tour $tour, \DateTimeInterface $occurredAt): AnalyticsEvent
    {
        return AnalyticsEvent::query()->create([
            'tipo_evento_codigo' => $type,
            'occurred_at' => $occurredAt,
            'tour_id' => $tour->id,
            'visitor_hash' => str_repeat('a', 64),
            'locale' => 'es',
            'moneda_codigo' => 'MXN',
        ]);
    }
}
