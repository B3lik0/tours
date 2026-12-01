@php($locale = app()->getLocale())

<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-3xl font-semibold tracking-tight text-slate-900">{{ __('checkout.success.title') }}</h1>
            <p role="status" class="mt-2 text-sm text-slate-600">{{ __('checkout.success.messages.'.$ticket->statusKey) }}</p>
        </div>

        <a
            href="{{ route('home', ['locale' => $locale]) }}"
            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 print:hidden"
        >
            {{ __('checkout.success.back_home') }}
        </a>
    </div>

    <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,28rem)_minmax(0,1fr)]">
        <x-ticket :ticket="$ticket" />

        @if ($ticket->voucherEligible || $ticket->calendar !== null)
            <aside class="space-y-6 lg:sticky lg:top-6">
                <x-voucher-action :ticket="$ticket" />

                @if ($ticket->calendar !== null)
                    <x-calendar-actions :calendar="$ticket->calendar" />
                @endif

                <x-invoice-action :ticket="$ticket" />
            </aside>
        @endif
    </div>
</div>
