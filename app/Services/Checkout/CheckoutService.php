<?php

namespace App\Services\Checkout;

use App\Models\CapacityHold;
use App\Models\Departure;
use App\Models\FeeAmortizationConfig;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemLine;
use App\Models\OrderWarningAck;
use App\Models\User;
use App\Services\Alerts\OperationalAlert;
use App\Services\Availability;
use App\Services\Cart;
use App\Services\Currency;
use App\Services\PriceResolver;
use App\Services\Stripe\StripeGateway;
use App\Services\TourContent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

final class CheckoutService
{
    public const RATE_LIMIT_PER_HOUR = 10;

    private const BOOKING_CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        private readonly StripeGateway $gateway,
        private readonly OrderExpiration $expiration,
        private readonly OperationalAlert $alerts,
    ) {}

    /**
     * Creates (or reuses) the pending order and its capacity holds inside one
     * transaction, then creates the Stripe Checkout Session after the commit.
     *
     * @param  array{name?: string, email?: string, phone?: string, terms?: bool, accepted_warnings?: array<int, string>, locale?: string}  $input
     *
     * @throws CheckoutException
     */
    public function start(array $input, ?User $user, string $ip): CheckoutStart
    {
        $name = trim((string) ($input['name'] ?? ''));
        $email = Str::lower(trim((string) ($input['email'] ?? '')));
        $phone = trim((string) ($input['phone'] ?? ''));
        $locale = in_array($input['locale'] ?? null, ['es', 'en'], true) ? $input['locale'] : app()->getLocale();
        $acceptedWarnings = array_values(array_filter(
            (array) ($input['accepted_warnings'] ?? []),
            fn ($key) => is_string($key)
        ));

        if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new CheckoutException(__('checkout.errors.contact'));
        }

        if (($input['terms'] ?? false) !== true) {
            throw new CheckoutException(__('checkout.errors.terms'));
        }

        $currency = Currency::current();
        $cart = app(Cart::class)->summary($currency);

        if ($cart['count'] === 0) {
            throw new CheckoutException(__('checkout.errors.empty_cart'));
        }

        $this->assertCartReady($cart);
        $this->ensureNotRateLimited($ip, $email);
        $this->hitRateLimits($ip, $email);

        $departureIds = array_map(
            fn (array $line) => $line['departure']->id,
            $cart['lines']
        );

        [$order, $reused] = DB::transaction(function () use (
            $departureIds,
            $currency,
            $locale,
            $name,
            $email,
            $phone,
            $user,
            $acceptedWarnings
        ) {
            $lockedDepartures = Departure::query()
                ->whereIn('id', $departureIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($lockedDepartures->count() !== count(array_unique($departureIds))) {
                throw new CheckoutException(__('checkout.errors.blocked'));
            }

            $cart = app(Cart::class)->summary($currency);
            $this->assertCartReady($cart);

            foreach ($cart['lines'] as $line) {
                $departure = $lockedDepartures->get($line['departure']->id);
                $this->assertLineBookable($line, $departure);
            }

            $warnings = CheckoutWarnings::forLines($cart['lines'], $locale);
            $requiredKeys = array_values(array_map(
                fn (array $warning) => $warning['key'],
                array_filter($warnings, fn (array $warning) => $warning['required'])
            ));

            if (array_diff($requiredKeys, $acceptedWarnings) !== []) {
                throw new CheckoutException(__('checkout.errors.warnings'));
            }

            $existing = $this->findReusableOrder($email, $currency, $cart);

            if ($existing !== null) {
                return [$existing, true];
            }

            $order = $this->createOrder(
                cart: $cart,
                warnings: $warnings,
                acceptedWarnings: $acceptedWarnings,
                name: $name,
                email: $email,
                phone: $phone,
                user: $user,
                terms: true,
                locale: $locale,
            );

            return [$order, false];
        });

        if ($reused && $order->stripe_session_id !== null) {
            try {
                $this->gateway->expireSession($order->stripe_session_id);
            } catch (Throwable $exception) {
                Log::warning('Could not expire previous Stripe session on reuse', [
                    'order_id' => $order->id,
                    'exception' => $exception,
                ]);
            }
        }

        $order->loadMissing('items.lines.category', 'items.departure.tour.translations');

        try {
            $session = $this->gateway->createCheckoutSession($this->sessionPayload($order, $locale));
        } catch (Throwable $exception) {
            Log::error('Could not create the Stripe Checkout Session', [
                'order_id' => $order->id,
                'exception' => $exception,
            ]);

            $this->alerts->notify('stripe.session_create_failed', __('admin.alerts.codes.stripe_session_create_failed'), [
                'order_id' => $order->id,
                'booking_code' => $order->booking_code,
                'error' => $exception::class,
            ], 'error');

            $this->expiration->releaseAfterFailedSession($order);

            throw new CheckoutException(__('checkout.errors.stripe'), previous: $exception);
        }

        if ($session->url === null) {
            $this->alerts->notify('stripe.session_create_failed', __('admin.alerts.codes.stripe_session_create_failed'), [
                'order_id' => $order->id,
                'booking_code' => $order->booking_code,
                'error' => 'missing_checkout_url',
            ], 'error');

            $this->expiration->releaseAfterFailedSession($order);

            throw new CheckoutException(__('checkout.errors.stripe'));
        }

        $order->forceFill(['stripe_session_id' => $session->id])->save();

        return new CheckoutStart($order, $session->url);
    }

    /**
     * @param  array{currency: string, lines: array<int, array<string, mixed>>, total: int, count: int, blocked: bool, price_changed: bool}  $cart
     */
    private function assertCartReady(array $cart): void
    {
        if ($cart['count'] === 0) {
            throw new CheckoutException(__('checkout.errors.empty_cart'));
        }

        if ($cart['price_changed']) {
            throw new CheckoutException(__('checkout.errors.price_changed'));
        }

        if ($cart['blocked']) {
            throw new CheckoutException(__('checkout.errors.blocked'));
        }
    }

    /**
     * @param  array<string, mixed>  $line
     */
    private function assertLineBookable(array $line, ?Departure $departure): void
    {
        if ($departure === null || $departure->estado_codigo !== 'abierta') {
            throw new CheckoutException(__('checkout.errors.closed'));
        }

        if ($departure->starts_at->lte(now()->addHours($line['tour']->booking_cutoff_hours))) {
            throw new CheckoutException(__('checkout.errors.closed'));
        }

        $people = 0;
        $occupying = 0;
        $adultAge = $line['tour']->categories->firstWhere('is_reference_from', true)?->age_from ?? 18;
        $hasAdult = false;

        foreach ($line['participants'] as $participant) {
            $quantity = (int) $participant['quantity'];
            $people += $quantity;

            if ($participant['category']->occupies_capacity) {
                $occupying += $quantity;
            }

            if ($quantity > 0 && $participant['category']->age_from >= $adultAge) {
                $hasAdult = true;
            }
        }

        if ($people < $line['tour']->min_people) {
            throw new CheckoutException(__('checkout.errors.min_people', ['min' => $line['tour']->min_people]));
        }

        if ($people > $line['tour']->max_people) {
            throw new CheckoutException(__('checkout.errors.max_people', ['max' => $line['tour']->max_people]));
        }

        if ($line['tour']->requires_adult && ! $hasAdult) {
            throw new CheckoutException(__('checkout.errors.adult'));
        }

        if ($occupying > Availability::remaining($departure)) {
            throw new CheckoutException(__('checkout.errors.capacity'));
        }
    }

    /**
     * @param  array{currency: string, lines: array<int, array<string, mixed>>, total: int, count: int}  $cart
     */
    private function findReusableOrder(string $email, string $currency, array $cart): ?Order
    {
        $candidates = Order::query()
            ->where('estado_codigo', 'pendiente')
            ->where('contact_email', $email)
            ->where('moneda_codigo', $currency)
            ->whereHas('holds', fn ($query) => $query->where('expires_at', '>', now()))
            ->with('items.lines')
            ->orderByDesc('id')
            ->get();

        foreach ($candidates as $candidate) {
            if ($this->matchesCart($candidate, $cart)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param  array{lines: array<int, array<string, mixed>>, total: int}  $cart
     */
    private function matchesCart(Order $order, array $cart): bool
    {
        if ((int) $order->total !== (int) $cart['total']) {
            return false;
        }

        $expected = [];

        foreach ($cart['lines'] as $line) {
            $participants = [];

            foreach ($line['participants'] as $participant) {
                if ((int) $participant['quantity'] > 0) {
                    $participants[$participant['category']->id] = (int) $participant['quantity'];
                }
            }

            ksort($participants);
            $expected[$line['departure']->id] = $participants;
        }

        ksort($expected);

        $actual = [];

        foreach ($order->items as $item) {
            $lines = [];

            foreach ($item->lines as $line) {
                $lines[$line->participant_category_id] = (int) $line->quantity;
            }

            ksort($lines);
            $actual[$item->departure_id] = $lines;
        }

        ksort($actual);

        return $expected === $actual;
    }

    /**
     * @param  array{currency: string, lines: array<int, array<string, mixed>>, total: int}  $cart
     * @param  array<int, array<string, mixed>>  $warnings
     * @param  array<int, string>  $acceptedWarnings
     */
    private function createOrder(
        array $cart,
        array $warnings,
        array $acceptedWarnings,
        string $name,
        string $email,
        string $phone,
        ?User $user,
        bool $terms,
        string $locale,
    ): Order {
        $order = Order::query()->create([
            'public_token' => Str::random(48),
            'booking_code' => $this->generateBookingCode(),
            'user_id' => $user?->id,
            'contact_name' => $name,
            'contact_email' => $email,
            'contact_phone' => $phone === '' ? null : $phone,
            'estado_codigo' => 'pendiente',
            'total' => $cart['total'],
            'moneda_codigo' => $cart['currency'],
            'locale' => $locale,
            'terms_accepted_at' => $terms ? now() : null,
        ]);

        $feeBp = (int) (FeeAmortizationConfig::query()
            ->where('moneda_codigo', $cart['currency'])
            ->value('percentage_bp') ?? 0);

        $holdMinutes = (int) config('stripe.hold_minutes');

        foreach ($cart['lines'] as $line) {
            $item = OrderItem::query()->create([
                'order_id' => $order->id,
                'departure_id' => $line['departure']->id,
                'estado_codigo' => 'pendiente',
                'subtotal' => $line['subtotal'],
            ]);

            $occupying = 0;

            foreach ($line['participants'] as $participant) {
                if ((int) $participant['quantity'] < 1) {
                    continue;
                }

                OrderItemLine::query()->create([
                    'order_item_id' => $item->id,
                    'participant_category_id' => $participant['category']->id,
                    'name' => TourContent::categoryName($participant['category']),
                    'quantity' => $participant['quantity'],
                    'base_price' => PriceResolver::basePrice(
                        $participant['category'],
                        $line['departure'],
                        $cart['currency']
                    ) ?? 0,
                    'public_price' => $participant['unit_price'],
                    'fee_percentage_bp' => $feeBp,
                ]);

                if ($participant['category']->occupies_capacity) {
                    $occupying += (int) $participant['quantity'];
                }
            }

            if ($occupying > 0) {
                CapacityHold::query()->create([
                    'departure_id' => $line['departure']->id,
                    'order_id' => $order->id,
                    'people' => $occupying,
                    'expires_at' => now()->addMinutes($holdMinutes),
                ]);
            }
        }

        foreach ($warnings as $warning) {
            if (! $warning['required'] || ! in_array($warning['key'], $acceptedWarnings, true)) {
                continue;
            }

            OrderWarningAck::query()->create([
                'order_id' => $order->id,
                'copied_text' => $warning['text'],
                'amount' => $warning['amount'],
                'accepted_at' => now(),
            ]);
        }

        return $order;
    }

    /**
     * @return array<string, mixed>
     */
    private function sessionPayload(Order $order, string $locale): array
    {
        $lineItems = [];

        foreach ($order->items as $item) {
            $tourName = TourContent::field($item->departure->tour, 'name', $locale) ?? $item->departure->tour->slug;

            foreach ($item->lines as $line) {
                $lineItems[] = [
                    'quantity' => $line->quantity,
                    'price_data' => [
                        'currency' => Str::lower($order->moneda_codigo),
                        'unit_amount' => $line->public_price,
                        'product_data' => [
                            'name' => $tourName.' · '.$line->name,
                        ],
                    ],
                ];
            }
        }

        return [
            'mode' => 'payment',
            'client_reference_id' => (string) $order->id,
            'customer_email' => $order->contact_email,
            'line_items' => $lineItems,
            'allowed_payment_method_types' => ['card'],
            'metadata' => [
                'order_id' => (string) $order->id,
            ],
            'success_url' => route('checkout.success', [
                'locale' => $locale,
                'token' => $order->public_token,
            ]),
            'cancel_url' => route('cart', ['locale' => $locale]),
            'expires_at' => now()
                ->addMinutes((int) config('stripe.session_minutes'))
                ->addSeconds((int) config('stripe.session_margin_seconds'))
                ->getTimestamp(),
            'automatic_tax' => ['enabled' => false],
            'allow_promotion_codes' => false,
            'phone_number_collection' => ['enabled' => false],
        ];
    }

    private function generateBookingCode(): string
    {
        $max = strlen(self::BOOKING_CODE_ALPHABET) - 1;

        do {
            $code = '';

            for ($i = 0; $i < 8; $i++) {
                $code .= self::BOOKING_CODE_ALPHABET[random_int(0, $max)];
            }
        } while (Order::query()->where('booking_code', $code)->exists());

        return $code;
    }

    private function ensureNotRateLimited(string $ip, string $email): void
    {
        if (RateLimiter::tooManyAttempts($this->ipKey($ip), self::RATE_LIMIT_PER_HOUR)
            || RateLimiter::tooManyAttempts($this->emailKey($email), self::RATE_LIMIT_PER_HOUR)) {
            throw new CheckoutException(__('checkout.errors.rate_limited'));
        }
    }

    private function hitRateLimits(string $ip, string $email): void
    {
        RateLimiter::hit($this->ipKey($ip), 3600);
        RateLimiter::hit($this->emailKey($email), 3600);
    }

    private function ipKey(string $ip): string
    {
        return 'checkout:ip:'.$ip;
    }

    private function emailKey(string $email): string
    {
        return 'checkout:email:'.Str::lower($email);
    }
}
