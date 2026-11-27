@php($locale = app()->getLocale())

<div class="mx-auto w-full max-w-2xl space-y-6">
    <h1 class="text-3xl font-semibold tracking-tight text-slate-900">{{ __('checkout.success.title') }}</h1>

    <div role="status" class="rounded-xl border border-slate-200 bg-white p-6">
        <p class="text-sm font-medium uppercase tracking-wide text-slate-500">{{ __('checkout.success.status') }}</p>
        <p class="mt-1 text-lg font-semibold text-slate-900">{{ __('checkout.statuses.'.$order->estado_codigo) }}</p>
        <p class="mt-2 text-sm text-slate-600">{{ __('checkout.success.messages.'.$order->estado_codigo) }}</p>

        <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-slate-500">{{ __('checkout.success.booking_code') }}</dt>
                <dd class="mt-0.5 font-mono text-base font-semibold text-slate-900">{{ $order->booking_code }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">{{ __('checkout.success.total') }}</dt>
                <dd class="mt-0.5 font-semibold text-slate-900">{{ \App\Services\Currency::format($order->total, $order->moneda_codigo) }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">{{ __('checkout.success.contact') }}</dt>
                <dd class="mt-0.5 text-slate-900">{{ $order->contact_name }} · {{ $order->contact_email }}</dd>
            </div>
        </dl>
    </div>

    <section class="rounded-xl border border-slate-200 bg-white p-6" aria-labelledby="checkout-success-lines">
        <h2 id="checkout-success-lines" class="text-lg font-semibold text-slate-900">{{ __('checkout.success.lines') }}</h2>

        <ul class="mt-4 space-y-4">
            @foreach ($order->items as $item)
                @php($tour = $item->departure->tour)
                <li class="border-b border-slate-100 pb-4 text-sm">
                    <p class="font-semibold text-slate-900">
                        {{ \App\Services\TourContent::field($tour, 'name') ?? $tour->slug }}
                    </p>
                    <p class="text-slate-600">
                        {{ __('checkout.date_time', [
                            'date' => \App\Services\Format::date($item->departure->starts_at, $tour->timezone),
                            'time' => \App\Services\Format::time($item->departure->starts_at, $tour->timezone),
                        ]) }}
                    </p>

                    <ul class="mt-2 space-y-1">
                        @foreach ($item->lines as $line)
                            <li class="flex items-center justify-between gap-3">
                                <span class="text-slate-700">{{ $line->name }} × {{ $line->quantity }}</span>
                                <span class="font-medium text-slate-900">{{ \App\Services\Currency::format($line->public_price * $line->quantity, $order->moneda_codigo) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </li>
            @endforeach
        </ul>
    </section>

    <a href="{{ route('home', ['locale' => $locale]) }}" class="inline-flex rounded-md border border-teal-700 px-4 py-2 text-sm font-semibold text-teal-800 hover:bg-teal-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
        {{ __('checkout.success.back_home') }}
    </a>
</div>
