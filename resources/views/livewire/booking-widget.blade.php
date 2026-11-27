@php
    $currency = \App\Services\Currency::current();
    $dates = $this->availableDates();
    $timeSlots = $this->timeSlots();
    $categories = $this->categories();
    $departure = $this->selectedDeparture();
    $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700';
@endphp

<section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="booking-title">
    <h2 id="booking-title" class="text-xl font-semibold tracking-tight text-slate-900">{{ __('tour.booking.title') }}</h2>

    @if ($dates === [])
        <p class="mt-4 text-sm text-slate-600">{{ __('tour.booking.no_dates') }}</p>
    @else
        <form wire:submit="addToCart" class="mt-5 space-y-5">
            <x-booking.calendar :dates="$dates" :date="$date" :today="$this->today()" />

            @if ($timeSlots !== [])
                <fieldset>
                    <legend class="text-sm font-medium text-slate-700">{{ __('tour.booking.time') }}</legend>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($timeSlots as $slot)
                            <button
                                type="button"
                                wire:click="selectDeparture({{ $slot['id'] }})"
                                aria-pressed="{{ $departureId === $slot['id'] ? 'true' : 'false' }}"
                                @disabled($slot['full'])
                                aria-disabled="{{ $slot['full'] ? 'true' : 'false' }}"
                                class="rounded-md border px-3 py-2 text-left text-sm {{ $focus }} {{ $departureId === $slot['id'] ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }} disabled:cursor-not-allowed disabled:border-slate-200 disabled:bg-slate-100 disabled:text-slate-400"
                            >
                                <span class="block font-semibold">{{ $slot['label'] }}</span>
                                @if ($slot['full'])
                                    <span class="block text-xs font-normal">{{ __('tour.booking.sold_out') }}</span>
                                @elseif ($slot['low'])
                                    <span class="block text-xs font-normal {{ $departureId === $slot['id'] ? 'text-teal-50' : 'text-slate-500' }}">
                                        {{ trans_choice('tour.booking.spots_left', $slot['remaining'], ['count' => $slot['remaining']]) }}
                                    </span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </fieldset>

                @if ($departure !== null)
                    <p class="text-sm text-slate-600">{{ __('tour.booking.remaining', ['count' => $this->remaining()]) }}</p>
                @endif
            @endif

            <fieldset>
                <legend class="text-sm font-medium text-slate-700">{{ __('tour.booking.participants') }}</legend>
                <ul class="mt-2 divide-y divide-slate-100">
                    @foreach ($categories as $category)
                        @php($unitPrice = $this->unitPrice($category))
                        <li class="py-3">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="font-medium text-slate-900">{{ \App\Services\TourContent::categoryName($category) }}</p>
                                    <p class="text-sm text-slate-500">
                                        @if ($category->age_to !== null)
                                            {{ __('tour.booking.age_range', ['from' => $category->age_from, 'to' => $category->age_to]) }}
                                        @else
                                            {{ __('tour.booking.age_from', ['age' => $category->age_from]) }}
                                        @endif
                                    </p>
                                    @if ($unitPrice !== null)
                                        <p class="text-sm text-slate-700">{{ \App\Services\Currency::format($unitPrice, $currency) }}</p>
                                    @endif
                                </div>

                                <div class="inline-flex items-center rounded-md border border-slate-300 bg-white">
                                    <button
                                        type="button"
                                        wire:click="decrement({{ $category->id }})"
                                        aria-label="{{ __('tour.booking.decrease', ['name' => \App\Services\TourContent::categoryName($category)]) }}"
                                        @disabled($this->quantity($category->id) === 0)
                                        class="px-2.5 py-1.5 text-slate-700 hover:bg-slate-100 {{ $focus }} disabled:cursor-not-allowed disabled:text-slate-300"
                                    >&minus;</button>
                                    <span class="w-8 border-x border-slate-200 py-1.5 text-center text-sm font-medium" aria-live="polite">{{ $this->quantity($category->id) }}</span>
                                    <button
                                        type="button"
                                        wire:click="increment({{ $category->id }})"
                                        aria-label="{{ __('tour.booking.increase', ['name' => \App\Services\TourContent::categoryName($category)]) }}"
                                        class="px-2.5 py-1.5 text-slate-700 hover:bg-slate-100 {{ $focus }}"
                                    >+</button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </fieldset>

            <p class="text-xs text-slate-500">{{ __('tour.booking.people_note', ['min' => $tour->min_people, 'max' => $tour->max_people]) }}</p>

            @if ($tour->requires_adult)
                <p class="text-xs text-slate-500">{{ __('tour.booking.adult_note') }}</p>
            @endif

            @error('booking')
                <p role="alert" class="rounded-md border border-red-300 bg-red-50 p-3 text-sm text-red-900">{{ $message }}</p>
            @enderror

            <div class="flex items-center justify-between border-t border-slate-200 pt-4" aria-live="polite">
                <span class="text-sm font-medium text-slate-700">{{ __('tour.booking.total') }}</span>
                <span class="text-xl font-semibold text-slate-900">{{ \App\Services\Currency::format($this->total(), $currency) }}</span>
            </div>

            <button
                id="booking-add"
                type="submit"
                class="w-full rounded-md bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 {{ $focus }}"
            >
                {{ __('tour.booking.add_to_cart') }}
            </button>
        </form>

        @if ($showAddedModal)
            <x-booking.added-modal :booking="$addedBooking" />
        @endif
    @endif
</section>
