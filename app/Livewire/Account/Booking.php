<?php

namespace App\Livewire\Account;

use App\Livewire\Auth\Concerns\UsesLocale;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Refund;
use App\Services\Account\Bookings;
use App\Services\Checkout\TicketData;
use App\Services\Currency;
use App\Services\Orders\CancellationException;
use App\Services\Orders\CancellationService;
use App\Services\Orders\CustomerCancellation;
use App\Services\TourContent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

#[Layout('components.layouts.app')]
class Booking extends Component
{
    use UsesLocale;

    private const CANCELLATION_ATTEMPTS_PER_MINUTE = 5;

    #[Locked]
    public string $bookingCode = '';

    #[Locked]
    public ?int $cancelItemId = null;

    #[Locked]
    public string $cancellationRequestToken = '';

    public bool $showCancelModal = false;

    public string $cancelNotice = '';

    /** success | warning | error */
    public string $cancelNoticeTone = 'success';

    public function mount(string $locale, string $bookingCode): void
    {
        $this->locale = $locale;
        $this->applyLocale();

        Bookings::linkGuestOrders(auth()->user());

        // Scope the lookup to the signed-in customer: any other order is a 404,
        // so the page never reveals that a booking code exists.
        Order::query()
            ->where('user_id', auth()->id())
            ->where('booking_code', $bookingCode)
            ->firstOrFail();

        $this->bookingCode = $bookingCode;
    }

    public function openCancelModal(int $itemId): void
    {
        $this->applyLocale();
        $this->resetNotice();

        $item = $this->ownedItem($itemId);

        $eligibility = app(CustomerCancellation::class)->eligibility($item, auth()->user());

        if (! $eligibility->isEligible()) {
            $this->closeCancelModal();
            $this->setNotice($this->reasonMessage($eligibility->reason), 'warning');

            return;
        }

        $this->cancelItemId = (int) $item->id;
        $this->cancellationRequestToken = (string) Str::uuid();
        $this->showCancelModal = true;
    }

    public function closeCancelModal(): void
    {
        $this->showCancelModal = false;
        $this->cancelItemId = null;
        $this->cancellationRequestToken = '';
    }

    public function cancelItem(int $itemId): void
    {
        $this->applyLocale();
        $this->resetNotice();

        $throttleKey = 'account-cancellation:'.auth()->id();

        if (RateLimiter::tooManyAttempts($throttleKey, self::CANCELLATION_ATTEMPTS_PER_MINUTE)) {
            $this->closeCancelModal();
            $this->setNotice(__('account.cancellation.errors.throttled'), 'warning');

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        $order = $this->ownedOrder();

        $item = $order->items()->whereKey($itemId)->firstOrFail();

        if ($this->cancelItemId !== $itemId || $this->cancellationRequestToken === '') {
            $this->closeCancelModal();
            $this->setNotice(__('account.cancellation.errors.session_expired'), 'warning');

            return;
        }

        $eligibility = app(CustomerCancellation::class)->eligibility($item, auth()->user());

        if (! $eligibility->isEligible()) {
            $this->closeCancelModal();
            $this->setNotice($this->reasonMessage($eligibility->reason), 'warning');

            return;
        }

        try {
            $result = app(CancellationService::class)->cancelWithPolicy(
                $item,
                false,
                null,
                'customer_requested',
                $this->cancellationRequestToken,
                customerSelfService: true,
            );
        } catch (CancellationException) {
            $fresh = $item->fresh();
            $freshEligibility = $fresh === null
                ? null
                : app(CustomerCancellation::class)->eligibility($fresh, auth()->user());

            $this->closeCancelModal();
            $this->setNotice(
                $freshEligibility !== null && ! $freshEligibility->isEligible()
                    ? $this->reasonMessage($freshEligibility->reason)
                    : __('account.cancellation.errors.generic'),
                'warning',
            );

            return;
        } catch (Throwable $exception) {
            Log::error('The customer cancellation action failed', [
                'order_item_id' => $item->id,
                'exception' => $exception,
            ]);

            $this->closeCancelModal();
            $this->setNotice(__('account.cancellation.errors.generic'), 'error');

            return;
        }

        $refund = $result->refund;

        $this->closeCancelModal();

        if ($refund === null) {
            $this->setNotice(__('account.cancellation.success.cancelled'), 'success');

            return;
        }

        $amount = Currency::format((int) $refund->amount, (string) $order->moneda_codigo);

        $this->setNotice(match ($refund->estado_codigo) {
            'completado' => __('account.cancellation.success.refunded', ['amount' => $amount]),
            'fallido' => __('account.cancellation.success.review'),
            default => __('account.cancellation.success.processing'),
        }, $refund->estado_codigo === 'fallido' ? 'warning' : 'success');
    }

    public function render(): View
    {
        $order = $this->ownedOrder();

        $ticket = TicketData::fromOrder($order, $this->locale);
        $cancellation = $this->cancellationView($order);
        $modalItem = null;

        foreach ($cancellation['items'] as $row) {
            if ($row['id'] === $this->cancelItemId) {
                $modalItem = $row;
            }
        }

        return view('livewire.account.booking', [
            'ticket' => $ticket,
            'cancellation' => $cancellation,
            'modalItem' => $modalItem,
        ]);
    }

    private function ownedOrder(): Order
    {
        return Order::query()
            ->where('user_id', auth()->id())
            ->where('booking_code', $this->bookingCode)
            ->with(['items.departure.tour.translations'])
            ->firstOrFail();
    }

    private function ownedItem(int $itemId): OrderItem
    {
        return $this->ownedOrder()->items()->whereKey($itemId)->firstOrFail();
    }

    /**
     * @return array{items: list<array{
     *     id: int,
     *     tour_name: string,
     *     date: string,
     *     time: string,
     *     timezone: string,
     *     starts_at: string,
     *     amount: int,
     *     amount_formatted: string,
     *     reason: string|null,
     *     cancelled: bool,
     *     cancellation_hours: int,
     *     refund: array{status: string, amount: int, amount_formatted: string}|null
     * }>}
     */
    private function cancellationView(Order $order): array
    {
        $service = app(CustomerCancellation::class);
        $items = [];

        foreach ($order->items as $item) {
            $eligibility = $service->eligibility($item, auth()->user());
            $cancelled = $item->estado_codigo === 'cancelado';

            if (! $cancelled && ! in_array($eligibility->reason, [
                CustomerCancellation::ELIGIBLE,
                CustomerCancellation::WITHIN_WINDOW,
            ], true)) {
                continue;
            }

            $refund = Refund::query()
                ->where('order_item_id', $item->id)
                ->orderByDesc('id')
                ->first();

            $departure = $item->departure;
            $tour = $departure?->tour;
            $local = $departure?->starts_at?->copy()
                ->setTimezone((string) ($tour?->timezone ?? config('app.timezone')))
                ->locale($this->locale);

            $amount = $cancelled
                ? (int) ($refund?->amount ?? 0)
                : $eligibility->refundAmount;

            $items[] = [
                'id' => (int) $item->id,
                'tour_name' => $tour === null
                    ? ''
                    : (TourContent::field($tour, 'name', $this->locale) ?? $tour->slug),
                'date' => $local?->isoFormat('LL') ?? '',
                'time' => $local?->format('H:i') ?? '',
                'timezone' => (string) ($tour?->timezone ?? ''),
                'starts_at' => $local?->toIso8601String() ?? '',
                'amount' => $amount,
                'amount_formatted' => Currency::format($amount, (string) $order->moneda_codigo),
                'reason' => $cancelled ? null : $eligibility->reason,
                'cancelled' => $cancelled,
                'cancellation_hours' => (int) ($tour?->cancellation_hours ?? 0),
                'refund' => $cancelled && $refund !== null
                    ? [
                        'status' => match ($refund->estado_codigo) {
                            'completado' => 'completed',
                            'fallido' => 'review',
                            default => 'pending',
                        },
                        'amount' => (int) $refund->amount,
                        'amount_formatted' => Currency::format((int) $refund->amount, (string) $order->moneda_codigo),
                    ]
                    : null,
            ];
        }

        return ['items' => $items];
    }

    private function reasonMessage(string $reason): string
    {
        if ($reason === CustomerCancellation::ELIGIBLE) {
            return '';
        }

        return (string) __('account.cancellation.reasons.'.$reason);
    }

    private function resetNotice(): void
    {
        $this->cancelNotice = '';
        $this->cancelNoticeTone = 'success';
    }

    private function setNotice(string $message, string $tone): void
    {
        $this->cancelNotice = $message;
        $this->cancelNoticeTone = $tone;
    }
}
