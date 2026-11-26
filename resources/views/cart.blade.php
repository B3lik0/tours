<x-layouts.app :title="__('cart.title')" :description="__('cart.title')">
    <h1 class="text-3xl font-semibold tracking-tight text-slate-900">{{ __('cart.title') }}</h1>

    @if (session('cart_added'))
        <div role="status" class="mt-4 rounded-lg border border-teal-200 bg-teal-50 p-4 text-sm text-teal-900">
            {{ __('cart.added') }}
        </div>
    @endif

    <div class="mt-6">
        <livewire:cart-page />
    </div>
</x-layouts.app>
