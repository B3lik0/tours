@props(['ticket'])

@if ($ticket->voucherEligible)
    @php($titleId = 'voucher-action-'.\Illuminate\Support\Str::random(8))

    <section
        {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white p-4 shadow-sm shadow-slate-200/60 print:hidden']) }}
        aria-labelledby="{{ $titleId }}"
    >
        <h2 id="{{ $titleId }}" class="text-sm font-semibold text-slate-900">{{ __('checkout.voucher.title') }}</h2>
        <p class="mt-1 text-xs text-slate-600">{{ __('checkout.voucher.hint') }}</p>

        <a
            href="{{ route('booking.voucher', ['locale' => $ticket->locale, 'token' => $ticket->publicToken]) }}"
            aria-label="{{ __('checkout.voucher.aria', ['code' => $ticket->bookingCode]) }}"
            class="mt-3 inline-flex items-center rounded-full bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
        >{{ __('checkout.voucher.download') }}</a>
    </section>
@endif
