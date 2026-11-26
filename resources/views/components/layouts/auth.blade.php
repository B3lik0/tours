<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name', 'Tours') }}</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    @livewireStyles
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-indigo-700 focus:shadow-lg">
        {{ __('auth.skip_to_content') }}
    </a>

    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex w-full max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-4">
            <a href="{{ url('/') }}" class="text-lg font-semibold tracking-tight text-slate-900">
                {{ config('app.name', 'Tours') }}
            </a>

            <nav aria-label="{{ config('app.name', 'Tours') }}" class="flex items-center gap-4 text-sm font-medium">
                @auth
                    <a href="{{ route('account', ['locale' => app()->getLocale()]) }}" class="rounded text-slate-600 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
                        {{ __('account.title') }}
                    </a>
                    <form method="POST" action="{{ route('logout', ['locale' => app()->getLocale()]) }}">
                        @csrf
                        <button type="submit" class="rounded text-slate-600 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
                            {{ __('auth.logout') }}
                        </button>
                    </form>
                @else
                    <a href="{{ route('login', ['locale' => app()->getLocale()]) }}" class="rounded text-slate-600 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
                        {{ __('auth.login') }}
                    </a>
                    <a href="{{ route('register', ['locale' => app()->getLocale()]) }}" class="rounded bg-indigo-600 px-3 py-2 text-white hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
                        {{ __('auth.register') }}
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="main-content" class="mx-auto w-full max-w-3xl px-4 py-10 sm:py-14">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>
