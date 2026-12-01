<x-layouts.app :title="__('checkout.invoice.title')" :description="__('checkout.invoice.intro', ['code' => $order->booking_code])">
    <div class="mx-auto w-full max-w-4xl space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-3xl font-semibold tracking-tight text-slate-900">{{ __('checkout.invoice.title') }}</h1>
                <p class="mt-2 text-sm text-slate-600">{{ __('checkout.invoice.intro', ['code' => $order->booking_code]) }}</p>
            </div>

            <a
                href="{{ route('checkout.success', ['locale' => app()->getLocale(), 'token' => $order->public_token]) }}"
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
            >
                {{ __('checkout.invoice.back') }}
            </a>
        </div>

        <livewire:invoice.request-form :order="$order" />
    </div>
</x-layouts.app>
