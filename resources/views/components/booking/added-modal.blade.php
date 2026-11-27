@props(['booking'])

@php($locale = app()->getLocale())

<div
    class="fixed inset-0 z-50"
    x-data="{
        close() {
            this.$wire.closeAddedModal().then(() => {
                document.getElementById('booking-add')?.focus();
            });
        },
        explore() {
            this.$wire.continueExploring().then(() => {
                document.getElementById('booking-add')?.focus();
            });
        },
        trap(event) {
            const focusables = this.$refs.dialog.querySelectorAll('a[href], button:not([disabled])');

            if (focusables.length === 0) {
                return;
            }

            const first = focusables[0];
            const last = focusables[focusables.length - 1];

            if (event.shiftKey && (document.activeElement === first || document.activeElement === this.$refs.dialog)) {
                event.preventDefault();
                last.focus();
            } else if (! event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
    }"
    x-init="$nextTick(() => $refs.dialog.focus())"
    x-on:keydown.escape.window="close()"
>
    <div class="absolute inset-0 bg-slate-900/50" aria-hidden="true"></div>

    <div class="relative flex min-h-full items-end justify-center p-4 sm:items-center" x-on:click.self="close()">
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="booking-added-title"
            aria-describedby="booking-added-intro"
            tabindex="-1"
            x-ref="dialog"
            x-on:keydown.tab="trap($event)"
            class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl focus:outline-none sm:p-6"
        >
            <h2 id="booking-added-title" class="text-lg font-semibold text-slate-900">{{ __('tour.booking.added.title') }}</h2>
            <p id="booking-added-intro" class="mt-1 text-sm text-slate-600">{{ __('tour.booking.added.intro') }}</p>

            <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm">
                <p class="font-semibold text-slate-900">{{ $booking['tour_name'] }}</p>
                <p class="mt-1 text-slate-600">{{ __('cart.date_time', ['date' => $booking['date'], 'time' => $booking['time']]) }}</p>

                <ul class="mt-3 space-y-1">
                    @foreach ($booking['participants'] as $participant)
                        <li class="flex flex-wrap justify-between gap-x-3">
                            <span>{{ $participant['quantity'] }} &times; {{ $participant['name'] }}</span>
                            <span class="font-medium text-slate-900">{{ \App\Services\Currency::format($participant['subtotal'], $booking['currency']) }}</span>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-3 flex justify-between border-t border-slate-200 pt-3 font-semibold text-slate-900">
                    <span>{{ __('cart.subtotal') }}</span>
                    <span>{{ \App\Services\Currency::format($booking['subtotal'], $booking['currency']) }}</span>
                </div>
            </div>

            <div class="mt-5 flex flex-col gap-2 sm:flex-row-reverse">
                <a
                    href="{{ route('cart', ['locale' => $locale]) }}"
                    class="rounded-md bg-teal-700 px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-teal-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
                >
                    {{ __('tour.booking.added.view_cart') }}
                </a>
                <button
                    type="button"
                    x-on:click="explore()"
                    class="rounded-md border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
                >
                    {{ __('tour.booking.added.continue') }}
                </button>
            </div>
        </div>
    </div>
</div>
