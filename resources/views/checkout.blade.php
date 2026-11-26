<x-layouts.app :title="__('site.checkout.title')" :description="__('site.checkout.coming_soon')">
    <div class="max-w-xl space-y-4">
        <h1 class="text-3xl font-semibold tracking-tight text-slate-900">{{ __('site.checkout.title') }}</h1>
        <p class="text-lg text-slate-600">{{ __('site.checkout.coming_soon') }}</p>
        <a href="{{ route('cart', ['locale' => app()->getLocale()]) }}" class="inline-flex rounded-md border border-teal-700 px-4 py-2 text-sm font-semibold text-teal-800 hover:bg-teal-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
            {{ __('site.checkout.back_to_cart') }}
        </a>
    </div>
</x-layouts.app>
