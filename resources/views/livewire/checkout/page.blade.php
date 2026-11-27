@php($locale = app()->getLocale())

<div class="space-y-8">
    <div>
        <h1 class="text-3xl font-semibold tracking-tight text-slate-900">{{ __('checkout.title') }}</h1>
        <p class="mt-2 text-slate-600">{{ __('checkout.intro') }}</p>
    </div>

    @if ($cart['price_changed'])
        <div role="alert" class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
            <p class="font-semibold">{{ __('checkout.price_changed_title') }}</p>
            <p>{{ __('checkout.price_changed') }}</p>
            <a href="{{ route('cart', ['locale' => $locale]) }}" class="mt-2 inline-block font-semibold underline">
                {{ __('checkout.back_to_cart') }}
            </a>
        </div>
    @endif

    @if ($cart['blocked'])
        <div role="alert" class="rounded-lg border border-red-300 bg-red-50 p-4 text-sm text-red-900">
            <p class="font-semibold">{{ __('checkout.blocked') }}</p>
            <a href="{{ route('cart', ['locale' => $locale]) }}" class="mt-2 inline-block font-semibold underline">
                {{ __('checkout.back_to_cart') }}
            </a>
        </div>
    @endif

    <div class="grid gap-8 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <form wire:submit="submit" class="space-y-6" novalidate>
            <section class="rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="checkout-contact-title">
                <h2 id="checkout-contact-title" class="text-lg font-semibold text-slate-900">{{ __('checkout.contact_title') }}</h2>

                <div class="mt-4 space-y-4">
                    <div>
                        <label for="checkout-name" class="block text-sm font-medium text-slate-700">{{ __('checkout.name') }}</label>
                        <input
                            id="checkout-name"
                            type="text"
                            wire:model="name"
                            autocomplete="name"
                            required
                            @error('name') aria-invalid="true" aria-describedby="checkout-name-error" @enderror
                            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600"
                        >
                        @error('name')
                            <p id="checkout-name-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="checkout-email" class="block text-sm font-medium text-slate-700">{{ __('checkout.email') }}</label>
                        <input
                            id="checkout-email"
                            type="email"
                            wire:model="email"
                            autocomplete="email"
                            required
                            @error('email') aria-invalid="true" aria-describedby="checkout-email-error" @enderror
                            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600"
                        >
                        @error('email')
                            <p id="checkout-email-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        @if ($accountHasPhone && ! $editingPhone)
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                                <span>
                                    {{ __('checkout.phone') }}:
                                    <span class="font-medium tabular-nums text-slate-900">{{ $phone }}</span>
                                </span>
                                <button
                                    type="button"
                                    wire:click="editPhone"
                                    class="rounded font-semibold text-teal-800 underline hover:text-teal-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
                                >
                                    ({{ __('checkout.phone_change') }})
                                </button>
                            </div>
                        @else
                            <label for="checkout-phone" class="block text-sm font-medium text-slate-700">{{ __('checkout.phone') }}</label>
                            <input
                                id="checkout-phone"
                                type="tel"
                                wire:model="phone"
                                autocomplete="tel"
                                required
                                @error('phone') aria-invalid="true" aria-describedby="checkout-phone-error" @enderror
                                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600"
                            >
                            @if ($accountHasPhone)
                                <div class="mt-2 flex items-start gap-2">
                                    <input
                                        id="checkout-save-phone"
                                        type="checkbox"
                                        wire:model="savePhoneToAccount"
                                        class="mt-0.5 size-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600"
                                    >
                                    <label for="checkout-save-phone" class="text-sm text-slate-700">
                                        {{ __('checkout.phone_save_account') }}
                                    </label>
                                </div>
                            @endif
                            @error('phone')
                                <p id="checkout-phone-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>
                </div>
            </section>

            @if ($warnings !== [])
                <section class="rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="checkout-warnings-title">
                    <h2 id="checkout-warnings-title" class="text-lg font-semibold text-slate-900">{{ __('checkout.warnings_title') }}</h2>

                    <ul class="mt-4 space-y-4">
                        @foreach ($warnings as $index => $warning)
                            <li class="text-sm text-slate-700">
                                <p>{{ $warning['text'] }}</p>

                                @if ($warning['amount'] !== null)
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ __('checkout.warning_amount', ['amount' => \App\Services\Currency::format($warning['amount'], $warning['currency'] ?? $cart['currency'])]) }}
                                    </p>
                                @endif

                                @if ($warning['required'])
                                    <div class="mt-2 flex items-start gap-2">
                                        <input
                                            id="checkout-warning-{{ $index }}"
                                            type="checkbox"
                                            wire:model="acceptedWarnings"
                                            value="{{ $warning['key'] }}"
                                            class="mt-0.5 size-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600"
                                        >
                                        <label for="checkout-warning-{{ $index }}" class="text-sm text-slate-700">
                                            {{ __('checkout.warning_required') }}
                                        </label>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    @error('acceptedWarnings')
                        <p class="mt-3 rounded-md bg-red-50 p-3 text-sm text-red-900" role="alert">{{ $message }}</p>
                    @enderror
                </section>
            @endif

            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex items-start gap-2">
                    <input
                        id="checkout-terms"
                        type="checkbox"
                        wire:model="terms"
                        required
                        @error('terms') aria-invalid="true" aria-describedby="checkout-terms-error" @enderror
                        class="mt-0.5 size-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600"
                    >
                    <label for="checkout-terms" class="text-sm text-slate-700">
                        {{ __('checkout.terms') }}
                        <a href="{{ route('legal', ['locale' => $locale, 'page' => 'terms']) }}" class="font-medium text-teal-800 underline">
                            {{ __('checkout.terms_link') }}
                        </a>
                    </label>
                </div>
                @error('terms')
                    <p id="checkout-terms-error" class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </section>

            @error('checkout')
                <div class="rounded-lg border border-red-300 bg-red-50 p-4 text-sm text-red-900" role="alert">
                    {{ $message }}
                </div>
            @enderror

            <button
                type="submit"
                wire:loading.attr="disabled"
                @disabled($cart['blocked'] || $cart['price_changed'] || $cart['count'] === 0)
                class="w-full rounded-md bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-600"
            >
                {{ __('checkout.pay') }}
            </button>

            <a href="{{ route('cart', ['locale' => $locale]) }}" class="block text-center text-sm font-medium text-teal-800 underline">
                {{ __('checkout.back_to_cart') }}
            </a>
        </form>

        <aside class="h-fit" aria-label="{{ __('checkout.summary_title') }}">
            <x-ticket :ticket="$ticket" />
        </aside>
    </div>
</div>
