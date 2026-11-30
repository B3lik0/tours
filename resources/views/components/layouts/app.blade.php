@props(['title' => null, 'description' => null])

@php
    $locale = app()->getLocale();
    $currency = \App\Services\Currency::current();
    $route = request()->route();
    $routeName = $route?->getName();
    $routeParameters = $route?->parameters() ?? [];
    $homeUrl = url('/'.$locale);
    $pageTitle = $title ? $title.' · '.config('app.name') : __('site.meta.title');
    $metaDescription = $description ?: __('site.meta.description');
    $canonical = url()->current();

    $localeUrl = function (string $targetLocale) use ($routeName, $routeParameters): string {
        if ($routeName === null) {
            return url('/'.$targetLocale);
        }

        return route($routeName, array_merge($routeParameters, ['locale' => $targetLocale]));
    };

    $alternates = [];

    if ($routeName !== null) {
        foreach (['es', 'en'] as $alternateLocale) {
            try {
                $alternates[$alternateLocale] = route(
                    $routeName,
                    array_merge($routeParameters, ['locale' => $alternateLocale])
                );
            } catch (\Throwable) {
                // Routes without a locale parameter do not get hreflang alternates.
            }
        }
    }

    $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ $canonical }}">
    @foreach ($alternates as $alternateLocale => $alternateUrl)
        <link rel="alternate" hreflang="{{ $alternateLocale }}" href="{{ $alternateUrl }}">
    @endforeach
    @if (isset($alternates['es']))
        <link rel="alternate" hreflang="x-default" href="{{ $alternates['es'] }}">
    @endif
    @php
        $socialImage = \App\Services\Seo\SeoMeta::image();
    @endphp
    <meta property="og:type" content="{{ $routeName === 'tour' ? 'product' : 'website' }}">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:locale" content="{{ $locale === 'es' ? 'es_MX' : 'en_US' }}">
    @foreach (['es' => 'es_MX', 'en' => 'en_US'] as $alternateLocale => $ogLocale)
        @if ($alternateLocale !== $locale)
            <meta property="og:locale:alternate" content="{{ $ogLocale }}">
        @endif
    @endforeach
    @if ($socialImage !== null)
        <meta property="og:image" content="{{ $socialImage }}">
    @endif
    <meta name="twitter:card" content="{{ $socialImage !== null ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    @if ($socialImage !== null)
        <meta name="twitter:image" content="{{ $socialImage }}">
    @endif
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full flex-col bg-slate-50 text-slate-900 antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-teal-700 focus:px-4 focus:py-2 focus:text-white">
        {{ __('site.skip_to_content') }}
    </a>

    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-3 px-4 py-4 sm:px-6">
            <a href="{{ $homeUrl }}" class="rounded text-xl font-semibold tracking-tight text-teal-800 {{ $focus }}" aria-label="{{ __('site.brand_home') }}">
                {{ config('app.name') }}
            </a>

            <nav aria-label="{{ __('site.nav.main') }}" class="flex flex-wrap items-center gap-4 text-sm font-medium text-slate-700">
                <a href="{{ $homeUrl }}" class="rounded hover:text-teal-800 {{ $focus }}">{{ __('site.nav.home') }}</a>
                <a href="{{ route('contact', ['locale' => $locale]) }}" class="rounded hover:text-teal-800 {{ $focus }}">{{ __('site.nav.contact') }}</a>
                @if (Route::has('cart'))
                    <a href="{{ route('cart', ['locale' => $locale]) }}" class="inline-flex items-center gap-1.5 rounded hover:text-teal-800 {{ $focus }}">
                        {{ __('site.nav.cart') }}
                        <livewire:cart-badge />
                    </a>
                @endif
            </nav>

            <div class="flex flex-wrap items-center gap-3 text-sm">
                <div role="group" aria-label="{{ __('site.language.label') }}" class="inline-flex overflow-hidden rounded-md border border-slate-300">
                    @foreach (['es' => 'site.language.es', 'en' => 'site.language.en'] as $code => $label)
                        <a
                            href="{{ $localeUrl($code) }}"
                            hreflang="{{ $code }}"
                            @if ($code === $locale) aria-current="true" @endif
                            class="px-2.5 py-1.5 {{ $code === $locale ? 'bg-teal-700 font-semibold text-white' : 'bg-white text-slate-700 hover:bg-slate-100' }} {{ $focus }}"
                        >{{ __($label) }}</a>
                    @endforeach
                </div>

                <div role="group" aria-label="{{ __('site.currency.label') }}" class="inline-flex overflow-hidden rounded-md border border-slate-300">
                    @foreach (['MXN', 'USD'] as $code)
                        <a
                            href="{{ route('currency.switch', ['locale' => $locale, 'currency' => $code]) }}"
                            @if ($code === $currency) aria-current="true" @endif
                            class="px-2.5 py-1.5 {{ $code === $currency ? 'bg-slate-900 font-semibold text-white' : 'bg-white text-slate-700 hover:bg-slate-100' }} {{ $focus }}"
                        >{{ $code }}</a>
                    @endforeach
                </div>

                <div class="flex items-center gap-3 text-slate-700">
                    @auth
                        @if (Route::has('account'))
                            <a href="{{ route('account') }}" class="rounded hover:text-teal-800 {{ $focus }}">{{ __('site.auth.account') }}</a>
                        @endif
                        @if (Route::has('logout'))
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="rounded hover:text-teal-800 {{ $focus }}">{{ __('site.auth.logout') }}</button>
                            </form>
                        @endif
                    @else
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}" class="rounded hover:text-teal-800 {{ $focus }}">{{ __('site.auth.login') }}</a>
                        @endif
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="rounded hover:text-teal-800 {{ $focus }}">{{ __('site.auth.register') }}</a>
                        @endif
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <main id="main-content" class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6 lg:py-12">
        {{ $slot }}
    </main>

    <footer class="border-t border-slate-200 bg-white">
        @php
            $footerSettings = app(\App\Services\Content\SiteSettings::class);
            $footerWhatsapp = $footerSettings->whatsappUrl();
            $footerSocial = array_filter([
                'facebook' => $footerSettings->get('facebook_url'),
                'instagram' => $footerSettings->get('instagram_url'),
            ]);
        @endphp
        <div class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-8 text-sm text-slate-600 sm:px-6 md:flex-row md:items-start md:justify-between">
            <div class="max-w-sm space-y-1">
                <p class="font-semibold text-slate-900">{{ config('app.name') }}</p>
                <p>{{ __('site.footer.tagline') }}</p>
            </div>

            <nav aria-label="{{ __('site.nav.footer') }}" class="flex flex-wrap gap-x-5 gap-y-2">
                <a href="{{ route('contact', ['locale' => $locale]) }}" class="rounded hover:text-teal-800 {{ $focus }}">{{ __('site.nav.contact') }}</a>
                <a href="{{ route('legal', ['locale' => $locale, 'page' => 'terms']) }}" class="rounded hover:text-teal-800 {{ $focus }}">{{ __('site.legal.terms.title') }}</a>
                <a href="{{ route('legal', ['locale' => $locale, 'page' => 'privacy']) }}" class="rounded hover:text-teal-800 {{ $focus }}">{{ __('site.legal.privacy.title') }}</a>
                <a href="{{ route('legal', ['locale' => $locale, 'page' => 'cookies']) }}" class="rounded hover:text-teal-800 {{ $focus }}">{{ __('site.legal.cookies.title') }}</a>
            </nav>

            @if ($footerWhatsapp !== null || $footerSocial !== [])
                <nav aria-label="{{ __('site.footer.social') }}" class="flex flex-wrap gap-x-5 gap-y-2">
                    @if ($footerWhatsapp !== null)
                        <a href="{{ $footerWhatsapp }}" rel="noopener noreferrer" class="rounded hover:text-teal-800 {{ $focus }}">{{ __('site.footer.whatsapp') }}</a>
                    @endif
                    @foreach ($footerSocial as $network => $url)
                        <a href="{{ $url }}" rel="noopener noreferrer" class="rounded hover:text-teal-800 {{ $focus }}">{{ __('site.footer.'.$network) }}</a>
                    @endforeach
                </nav>
            @endif

            <p>&copy; {{ date('Y') }} {{ config('app.name') }}. {{ __('site.footer.rights') }}</p>
        </div>
    </footer>
    <x-cookie-notice />
</body>
</html>
