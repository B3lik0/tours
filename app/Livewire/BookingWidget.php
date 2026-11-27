<?php

namespace App\Livewire;

use App\Models\Departure;
use App\Models\ParticipantCategory;
use App\Models\Tour;
use App\Services\Availability;
use App\Services\Cart;
use App\Services\Currency;
use App\Services\Format;
use App\Services\PriceResolver;
use App\Services\TourContent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;

class BookingWidget extends Component
{
    private const LOW_CAPACITY = 5;

    #[Locked]
    public Tour $tour;

    public string $date = '';

    public ?int $departureId = null;

    /** @var array<int, int> */
    public array $quantities = [];

    public bool $showAddedModal = false;

    /** @var array<string, mixed> */
    public array $addedBooking = [];

    private ?Collection $openCache = null;

    private ?Collection $eligibleCache = null;

    private ?Collection $categoriesCache = null;

    public function mount(Tour $tour): void
    {
        $this->tour = $tour;
        $this->quantities = $this->categories()
            ->mapWithKeys(fn (ParticipantCategory $category) => [$category->id => 0])
            ->all();

        $this->date = (string) ($this->availableDates()[0] ?? '');
        $this->departureId = $this->firstAvailableSlot();
    }

    public function selectDate(string $date): void
    {
        $this->date = $date;
        $this->syncSelection();
    }

    public function selectDeparture(int $departureId): void
    {
        $this->departureId = $departureId;
        $this->updatedDepartureId();
    }

    public function updatedDate(): void
    {
        $this->syncSelection();
    }

    public function updatedDepartureId(): void
    {
        $available = $this->availableSlotIds();

        if ($this->departureId === null || ! in_array($this->departureId, $available, true)) {
            $this->departureId = $available[0] ?? null;
        }

        $this->resetValidation();
    }

    public function increment(int $categoryId): void
    {
        if ($this->category($categoryId) === null) {
            return;
        }

        $this->quantities[$categoryId] = min(99, $this->quantity($categoryId) + 1);
        $this->resetValidation();
    }

    public function decrement(int $categoryId): void
    {
        if ($this->category($categoryId) === null) {
            return;
        }

        $this->quantities[$categoryId] = max(0, $this->quantity($categoryId) - 1);
        $this->resetValidation();
    }

    public function addToCart(): void
    {
        $this->resetValidation();
        $this->showAddedModal = false;

        $departure = $this->selectedDeparture();
        $error = $this->validationError($departure);

        if ($error !== null) {
            $this->addError('booking', $this->errorMessage($error));

            return;
        }

        $participants = array_filter(
            $this->quantities,
            fn ($quantity) => (int) $quantity > 0
        );

        app(Cart::class)->add($departure->id, $participants);

        session()->flash('cart_added', __('cart.added'));

        $this->addedBooking = $this->addedBookingSummary($departure, $participants);
        $this->showAddedModal = true;

        $this->dispatch('cart-updated');
    }

    public function closeAddedModal(): void
    {
        $this->showAddedModal = false;
        $this->addedBooking = [];
    }

    public function continueExploring(): void
    {
        $this->closeAddedModal();

        $this->quantities = $this->categories()
            ->mapWithKeys(fn (ParticipantCategory $category) => [$category->id => 0])
            ->all();

        $this->date = (string) ($this->availableDates()[0] ?? '');
        $this->syncSelection();
    }

    /**
     * @return Collection<int, ParticipantCategory>
     */
    public function categories(): Collection
    {
        return $this->categoriesCache ??= $this->tour->categories()
            ->where('active', true)
            ->orderBy('position')
            ->with('translations')
            ->get();
    }

    /**
     * @return array<int, string>
     */
    public function availableDates(): array
    {
        $dates = [];

        foreach ($this->eligibleDepartures() as $departure) {
            $dates[$this->dateKey($departure)] = true;
        }

        $dates = array_keys($dates);
        sort($dates);

        return $dates;
    }

    public function firstMonth(): ?string
    {
        $dates = $this->availableDates();

        return $dates === [] ? null : substr($dates[0], 0, 7);
    }

    public function lastMonth(): ?string
    {
        $dates = $this->availableDates();

        return $dates === [] ? null : substr($dates[count($dates) - 1], 0, 7);
    }

    public function today(): string
    {
        return now()->setTimezone($this->tour->timezone)->format('Y-m-d');
    }

    /**
     * Every open departure of the selected date, including full ones so they
     * can be shown as disabled.
     *
     * @return array<int, array{id: int, label: string, remaining: int, low: bool, full: bool}>
     */
    public function timeSlots(): array
    {
        $slots = [];

        foreach ($this->openDepartures() as $departure) {
            if ($this->dateKey($departure) !== $this->date) {
                continue;
            }

            $remaining = Availability::remaining($departure);

            $slots[] = [
                'id' => $departure->id,
                'label' => Format::time($departure->starts_at, $this->tour->timezone),
                'remaining' => $remaining,
                'low' => $remaining > 0 && $remaining <= self::LOW_CAPACITY,
                'full' => $remaining === 0,
            ];
        }

        return $slots;
    }

    public function selectedDeparture(): ?Departure
    {
        if ($this->departureId === null) {
            return null;
        }

        return $this->openDepartures()->first(
            fn (Departure $departure) => $departure->id === (int) $this->departureId
                && $this->dateKey($departure) === $this->date
        );
    }

    public function quantity(int $categoryId): int
    {
        return (int) ($this->quantities[$categoryId] ?? 0);
    }

    public function unitPrice(ParticipantCategory $category): ?int
    {
        $departure = $this->selectedDeparture();

        return $departure === null
            ? null
            : PriceResolver::unitPrice($category, $departure, Currency::current());
    }

    public function total(): int
    {
        $total = 0;

        foreach ($this->categories() as $category) {
            $total += $this->quantity($category->id) * ($this->unitPrice($category) ?? 0);
        }

        return $total;
    }

    public function participantsCount(): int
    {
        $count = 0;

        foreach ($this->categories() as $category) {
            $count += $this->quantity($category->id);
        }

        return $count;
    }

    public function capacityUsed(): int
    {
        $count = 0;

        foreach ($this->categories() as $category) {
            if ($category->occupies_capacity) {
                $count += $this->quantity($category->id);
            }
        }

        return $count;
    }

    public function remaining(): int
    {
        $departure = $this->selectedDeparture();

        return $departure === null ? 0 : Availability::remaining($departure);
    }

    public function render(): View
    {
        return view('livewire.booking-widget');
    }

    private function syncSelection(): void
    {
        if (! in_array($this->date, $this->availableDates(), true)) {
            $this->date = (string) ($this->availableDates()[0] ?? '');
        }

        $available = $this->availableSlotIds();

        if ($this->departureId === null || ! in_array($this->departureId, $available, true)) {
            $this->departureId = $available[0] ?? null;
        }

        $this->resetValidation();
    }

    /**
     * @return array<int, int>
     */
    private function availableSlotIds(): array
    {
        return array_values(array_map(
            fn (array $slot) => $slot['id'],
            array_filter($this->timeSlots(), fn (array $slot) => ! $slot['full'])
        ));
    }

    private function firstAvailableSlot(): ?int
    {
        return $this->availableSlotIds()[0] ?? null;
    }

    /**
     * @param  array<int|string, int>  $participants
     * @return array<string, mixed>
     */
    private function addedBookingSummary(Departure $departure, array $participants): array
    {
        $currency = Currency::current();
        $lines = [];
        $subtotal = 0;

        foreach ($this->categories() as $category) {
            $quantity = (int) ($participants[$category->id] ?? 0);

            if ($quantity === 0) {
                continue;
            }

            $lineSubtotal = ($this->unitPrice($category) ?? 0) * $quantity;
            $subtotal += $lineSubtotal;

            $lines[] = [
                'name' => TourContent::categoryName($category),
                'quantity' => $quantity,
                'subtotal' => $lineSubtotal,
            ];
        }

        return [
            'tour_name' => TourContent::field($this->tour, 'name') ?? $this->tour->slug,
            'date' => Format::date($departure->starts_at, $this->tour->timezone),
            'time' => Format::time($departure->starts_at, $this->tour->timezone),
            'participants' => $lines,
            'subtotal' => $subtotal,
            'currency' => $currency,
        ];
    }

    /**
     * @return Collection<int, Departure>
     */
    private function openDepartures(): Collection
    {
        return $this->openCache ??= $this->tour->departures()
            ->where('estado_codigo', 'abierta')
            ->where('starts_at', '>', now()->addHours($this->tour->booking_cutoff_hours))
            ->orderBy('starts_at')
            ->get();
    }

    /**
     * @return Collection<int, Departure>
     */
    private function eligibleDepartures(): Collection
    {
        return $this->eligibleCache ??= $this->openDepartures()
            ->filter(fn (Departure $departure) => Availability::remaining($departure) > 0)
            ->values();
    }

    private function dateKey(Departure $departure): string
    {
        return $departure->starts_at
            ->copy()
            ->setTimezone($this->tour->timezone)
            ->format('Y-m-d');
    }

    private function category(int $categoryId): ?ParticipantCategory
    {
        return $this->categories()->first(
            fn (ParticipantCategory $category) => $category->id === $categoryId
        );
    }

    private function validationError(?Departure $departure): ?string
    {
        if ($departure === null) {
            return 'closed';
        }

        $count = $this->participantsCount();

        if ($count === 0) {
            return 'no_participants';
        }

        if ($count < $this->tour->min_people) {
            return 'min_people';
        }

        if ($count > $this->tour->max_people) {
            return 'max_people';
        }

        if ($this->tour->requires_adult && ! $this->hasAdult()) {
            return 'adult';
        }

        if ($this->capacityUsed() > $this->remaining()) {
            return 'capacity';
        }

        return null;
    }

    private function hasAdult(): bool
    {
        // The reference category defines the adult age threshold (e.g. 12+),
        // so national adult categories with the same age range also qualify.
        $adultAge = $this->categories()->firstWhere('is_reference_from', true)?->age_from ?? 18;

        foreach ($this->categories() as $category) {
            if ($category->age_from >= $adultAge && $this->quantity($category->id) > 0) {
                return true;
            }
        }

        return false;
    }

    private function errorMessage(string $error): string
    {
        return match ($error) {
            'min_people' => __('tour.booking.errors.min_people', ['min' => $this->tour->min_people]),
            'max_people' => __('tour.booking.errors.max_people', ['max' => $this->tour->max_people]),
            default => __("tour.booking.errors.{$error}"),
        };
    }
}
