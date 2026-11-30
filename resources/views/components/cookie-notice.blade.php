@php
    $acknowledged = \App\Support\CookieConsent::acknowledged(request());
    $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700';
@endphp

@unless ($acknowledged)
    <div
        role="region"
        aria-label="{{ __('site.cookie_notice.label') }}"
        x-data="{ submitted: false }"
        x-show="! submitted"
        @submit="submitted = true"
        class="fixed inset-x-0 bottom-0 z-50 border-t border-slate-200 bg-white/95 shadow-lg print:hidden"
    >
        <div class="mx-auto flex max-w-6xl flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <p class="max-w-3xl text-sm leading-6 text-slate-700">
                {{ __('site.cookie_notice.text') }}
                <a
                    href="{{ route('legal', ['locale' => app()->getLocale(), 'page' => 'cookies']) }}"
                    class="rounded font-medium text-teal-800 underline hover:text-teal-900 {{ $focus }}"
                >{{ __('site.cookie_notice.link') }}</a>.
            </p>

            <form method="POST" action="{{ route('cookie-notice.ack') }}" class="shrink-0">
                @csrf
                <button
                    type="submit"
                    class="rounded-md bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800 {{ $focus }}"
                >{{ __('site.cookie_notice.accept') }}</button>
            </form>
        </div>
    </div>
@endunless
