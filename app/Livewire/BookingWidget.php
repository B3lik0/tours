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
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;

class BookingWidget extends Component
{
    #[Locked]
    public Tour $tour;

    public string $date = '';

    public ?int $departureId = null;

    /** @var array<int, int> */
    public array $quantities = [];

    private ?Collection $eligibleCache = null;

    private ?Collection $categoriesCache = null;

    public function mount(Tour $tour): void
    {
        $this->tour = $tour;
        $this->quantities = $this->categories()
            ->mapWithKeys(fn (ParticipantCategory $category) => [$category->id => 0])
            ->all();

        $this->date = (string) (array_key_first($this->dates()) ?? '');

        $firstDeparture = array_key_first($this->times());
        $this->departureId = $firstDeparture === null ? null : (int) $firstDeparture;
    }

    public function updatedDate(): void
    {
        if (! array_key_exists($this->date, $this->dates())) {
            $this->date = (string) (array_key_first($this->dates()) ?? '');
        }

        $firstDeparture = array_key_first($this->times());
        $this->departureId = $firstDeparture === null ? null : (int) $firstDeparture;
        $this->resetValidation();
    }

    public function updatedDepartureId(): void
    {
        $times = $this->times();

        if ($this->departureId === null || ! array_key_exists($this->departureId, $times)) {
            $firstDeparture = array_key_first($times);
            $this->departureId = $firstDeparture === null ? null : (int) $firstDeparture;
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

        $this->redirect(route('cart', ['locale' => app()->getLocale()]));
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
     * @return array<string, string>
     */
    public function dates(): array
    {
        $dates = [];

        foreach ($this->eligibleDepartures() as $departure) {
            $key = $this->dateKey($departure);
            $dates[$key] ??= Format::date($departure->starts_at, $this->tour->timezone);
        }

        return $dates;
    }

    /**
     * @return array<int, string>
     */
    public function times(): array
    {
        $times = [];

        foreach ($this->eligibleDepartures() as $departure) {
            if ($this->dateKey($departure) !== $this->date) {
                continue;
            }

            $times[$departure->id] = Format::time($departure->starts_at, $this->tour->timezone);
        }

        return $times;
    }

    public function selectedDeparture(): ?Departure
    {
        if ($this->departureId === null) {
            return null;
        }

        return $this->eligibleDepartures()->first(
            fn (Departure $departure) => $departure->id === (int) $this->departureId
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

    /**
     * @return Collection<int, Departure>
     */
    private function eligibleDepartures(): Collection
    {
        return $this->eligibleCache ??= $this->tour->departures()
            ->where('estado_codigo', 'abierta')
            ->where('starts_at', '>', now()->addHours($this->tour->booking_cutoff_hours))
            ->orderBy('starts_at')
            ->get()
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
