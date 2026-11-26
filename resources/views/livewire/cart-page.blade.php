@php($locale = app()->getLocale())

<div class="space-y-8">
    @if ($cart['lines'] === [])
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <p class="text-lg font-medium text-slate-900">{{ __('cart.empty') }}</p>
            <a href="{{ route('home', ['locale' => $locale]) }}" class="mt-4 inline-flex rounded-md bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                {{ __('cart.empty_action') }}
            </a>
        </div>
    @else
        @if ($cart['price_changed'])
            <div role="alert" class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
                <p class="font-semibold">{{ __('cart.price_changed_title') }}</p>
                <p>{{ __('cart.price_changed') }}</p>
            </div>
        @endif

        @if ($cart['blocked'])
            <div role="alert" class="rounded-lg border border-red-300 bg-red-50 p-4 text-sm text-red-900">
                {{ __('cart.blocked') }}
            </div>
        @endif

        <div class="grid gap-8 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
            <div class="space-y-4">
                @foreach ($cart['lines'] as $line)
                    <section
                        class="rounded-xl border border-slate-200 bg-white p-5"
                        aria-labelledby="cart-line-{{ $line['departure']->id }}"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 id="cart-line-{{ $line['departure']->id }}" class="text-lg font-semibold text-slate-900">
                                    <a href="{{ route('tour', ['locale' => $locale, 'slug' => $line['tour']->slug]) }}" class="rounded hover:text-teal-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                                        {{ $line['tour_name'] }}
                                    </a>
                                </h2>
                                <p class="mt-1 text-sm text-slate-600">
                                    {{ __('cart.date_time', ['date' => $line['date'], 'time' => $line['time']]) }}
                                </p>
                            </div>

                            <button
                                type="button"
                                wire:click="remove({{ $line['departure']->id }})"
                                class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
                            >
                                {{ __('cart.remove') }}
                            </button>
                        </div>

                        <ul class="mt-4 divide-y divide-slate-100">
                            @foreach ($line['participants'] as $participant)
                                <li class="py-3">
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <p class="font-medium text-slate-900">{{ $participant['name'] }}</p>
                                            <p class="text-sm text-slate-500">
                                                {{ __('cart.unit_price') }}: {{ \App\Services\Currency::format($participant['unit_price'], $cart['currency']) }}
                                            </p>
                                        </div>

                                        <div class="flex items-center gap-3">
                                            <div class="inline-flex items-center rounded-md border border-slate-300 bg-white">
                                                <button
                                                    type="button"
                                                    wire:click="decrement({{ $line['departure']->id }}, {{ $participant['category']->id }})"
                                                    aria-label="{{ __('cart.decrease', ['name' => $participant['name']]) }}"
                                                    class="px-2.5 py-1.5 text-slate-700 hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
                                                >&minus;</button>
                                                <span class="w-8 border-x border-slate-200 py-1.5 text-center text-sm font-medium" aria-live="polite">{{ $participant['quantity'] }}</span>
                                                <button
                                                    type="button"
                                                    wire:click="increment({{ $line['departure']->id }}, {{ $participant['category']->id }})"
                                                    aria-label="{{ __('cart.increase', ['name' => $participant['name']]) }}"
                                                    class="px-2.5 py-1.5 text-slate-700 hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
                                                >+</button>
                                            </div>

                                            <span class="w-28 text-right text-sm font-semibold text-slate-900">
                                                {{ \App\Services\Currency::format($participant['subtotal'], $cart['currency']) }}
                                            </span>
                                        </div>
                                    </div>

                                    @if ($participant['changed'])
                                        <p role="alert" class="mt-2 text-sm text-amber-800">
                                            {{ __('cart.price_changed', [
                                                'name' => $participant['name'],
                                                'old' => \App\Services\Currency::format($participant['seen_price'], $cart['currency']),
                                                'new' => \App\Services\Currency::format($participant['unit_price'], $cart['currency']),
                                            ]) }}
                                        </p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>

                        @if ($line['blocked'])
                            <p role="alert" class="mt-3 rounded-md bg-red-50 p-3 text-sm text-red-900">
                                {{ $line['block_reason'] === 'capacity' ? __('cart.blocked_capacity') : __('cart.blocked_closed') }}
                            </p>
                        @endif

                        <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 text-sm">
                            <span class="text-slate-600">{{ __('cart.subtotal') }}</span>
                            <span class="font-semibold text-slate-900">{{ \App\Services\Currency::format($line['subtotal'], $cart['currency']) }}</span>
                        </div>
                    </section>
                @endforeach
            </div>

            <aside class="h-fit rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-base font-medium text-slate-700">{{ __('cart.total') }}</span>
                    <span class="text-xl font-semibold text-slate-900">{{ \App\Services\Currency::format($cart['total'], $cart['currency']) }}</span>
                </div>
                <p class="mt-1 text-xs text-slate-500">{{ __('cart.currency_note', ['currency' => $cart['currency']]) }}</p>

                <div class="mt-5 space-y-2">
                    @if ($cart['blocked'])
                        <button
                            type="button"
                            disabled
                            aria-disabled="true"
                            class="w-full cursor-not-allowed rounded-md bg-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600"
                        >
                            {{ __('cart.pay') }}
                        </button>
                    @else
                        <a
                            href="{{ route('checkout', ['locale' => $locale]) }}"
                            class="block w-full rounded-md bg-teal-700 px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-teal-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
                        >
                            {{ __('cart.pay') }}
                        </a>
                    @endif

                    <button
                        type="button"
                        wire:click="clear"
                        class="w-full rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
                    >
                        {{ __('cart.clear') }}
                    </button>
                </div>
            </aside>
        </div>
    @endif
</div>
