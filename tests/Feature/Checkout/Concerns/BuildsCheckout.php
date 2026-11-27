<?php

namespace Tests\Feature\Checkout\Concerns;

use App\Models\Departure;
use App\Models\ParticipantCategory;
use App\Models\Tour;
use App\Services\Cart;
use App\Services\Checkout\CheckoutService;
use App\Services\Checkout\CheckoutStart;
use App\Services\Checkout\CheckoutWarnings;
use App\Services\Currency;
use App\Services\Stripe\FakeStripeGateway;
use Illuminate\Testing\TestResponse;

trait BuildsCheckout
{
    protected FakeStripeGateway $stripe;

    protected function bootCheckoutEnvironment(): void
    {
        $this->seed();
        $this->withoutVite();
        $this->app->setLocale('es');
        session(['currency' => 'MXN']);

        config([
            'services.stripe.secret' => 'fake-stripe-secret',
            'services.stripe.key' => 'pk_test_dummy',
            'services.stripe.webhook_secret' => 'whsec_test_dummy',
        ]);

        $this->stripe = app(FakeStripeGateway::class);
    }

    protected function tour(string $slug = 'isla-mujeres-catamaran'): Tour
    {
        return Tour::query()->where('slug', $slug)->firstOrFail();
    }

    protected function departure(?Tour $tour = null): Departure
    {
        $tour ??= $this->tour();

        return $tour->departures()
            ->where('starts_at', '>', now()->addHours($tour->booking_cutoff_hours))
            ->whereDoesntHave('prices')
            ->orderBy('starts_at')
            ->firstOrFail();
    }

    protected function adult(Tour $tour): ParticipantCategory
    {
        return $tour->categories()->where('is_reference_from', true)->firstOrFail();
    }

    protected function child(Tour $tour): ParticipantCategory
    {
        return $tour->categories()->where('position', 1)->firstOrFail();
    }

    protected function nationalAdult(Tour $tour): ParticipantCategory
    {
        return $tour->categories()
            ->where('is_national', true)
            ->orderBy('position')
            ->firstOrFail();
    }

    /**
     * @param  array<int, int>  $participants
     */
    protected function addCart(Departure $departure, array $participants, ?string $currency = null): void
    {
        app(Cart::class)->add($departure->id, $participants, $currency);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function checkoutInput(array $overrides = []): array
    {
        $summary = app(Cart::class)->summary(Currency::current());

        return array_merge([
            'name' => 'Ana Traveler',
            'email' => 'ana@example.com',
            'phone' => '+52 998 123 4567',
            'terms' => true,
            'accepted_warnings' => CheckoutWarnings::requiredKeys($summary['lines']),
            'locale' => 'es',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function startCheckout(array $overrides = [], string $ip = '127.0.0.1'): CheckoutStart
    {
        return app(CheckoutService::class)->start(
            $this->checkoutInput($overrides),
            auth()->user(),
            $ip
        );
    }

    /**
     * @param  array<string, mixed>  $event
     */
    protected function webhook(array $event, ?string $signature = null): TestResponse
    {
        $payload = json_encode($event, JSON_THROW_ON_ERROR);

        return $this->call(
            'POST',
            '/stripe/webhook',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_STRIPE_SIGNATURE' => $signature ?? FakeStripeGateway::sign($payload),
            ],
            $payload
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function completedEvent(string $orderSessionId, string $eventId = 'evt_test_completed'): array
    {
        return [
            'id' => $eventId,
            'type' => 'checkout.session.completed',
            'data' => ['object' => $this->stripe->sessionPayload($orderSessionId)],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function expiredEvent(string $orderSessionId, string $eventId = 'evt_test_expired'): array
    {
        return [
            'id' => $eventId,
            'type' => 'checkout.session.expired',
            'data' => ['object' => $this->stripe->sessionPayload($orderSessionId)],
        ];
    }
}
