@php($locale = app()->getLocale())

<div class="mx-auto w-full max-w-md space-y-6">
    <h1 class="text-3xl font-semibold tracking-tight text-slate-900">{{ __('checkout.success.title') }}</h1>

    <p role="status" class="text-sm text-slate-600">{{ __('checkout.success.messages.'.$ticket->statusKey) }}</p>

    <x-ticket :ticket="$ticket" />

    @if ($ticket->warningGroups !== [])
        <section class="rounded-xl border border-amber-300 bg-amber-50 p-5" aria-labelledby="checkout-success-warnings">
            <h2 id="checkout-success-warnings" class="text-lg font-semibold text-amber-950">{{ __('checkout.warnings_title') }}</h2>

            @foreach ($ticket->warningGroups as $group)
                <h3 class="mt-4 text-sm font-semibold text-amber-950">{{ $group['tour_name'] }}</h3>
                <ul class="mt-2 space-y-2 text-sm text-amber-950">
                    @foreach ($group['warnings'] as $warning)
                        <li>
                            {{ $warning['text'] }}
                            @if ($warning['amount'] !== null)
                                <span class="mt-1 block text-xs font-medium">
                                    {{ __('checkout.warning_amount', ['amount' => \App\Services\Currency::format($warning['amount'], (string) ($warning['currency'] ?? $ticket->currency))]) }}
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </section>
    @endif

    <a href="{{ route('home', ['locale' => $locale]) }}" class="inline-flex rounded-md border border-teal-700 px-4 py-2 text-sm font-semibold text-teal-800 hover:bg-teal-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 print:hidden">
        {{ __('checkout.success.back_home') }}
    </a>
</div>
