<div class="mx-auto w-full max-w-md rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8">
    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ __('auth.login_title') }}</h1>
    <p class="mt-2 text-sm text-slate-600">{{ __('auth.login_subtitle') }}</p>

    @if (session('status'))
        <p class="mt-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            {{ session('status') }}
        </p>
    @endif

    <form wire:submit="login" class="mt-6 space-y-5" novalidate>
        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">{{ __('auth.email') }}</label>
            <input
                id="email"
                type="email"
                wire:model="email"
                autocomplete="email"
                required
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
            @error('email')
                <p id="email-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="flex items-center justify-between gap-3">
                <label for="password" class="block text-sm font-medium text-slate-700">{{ __('auth.password') }}</label>
                <a href="{{ route('password.request', ['locale' => $locale]) }}" class="text-sm font-medium text-indigo-700 hover:text-indigo-900">
                    {{ __('auth.forgot_password') }}
                </a>
            </div>
            <input
                id="password"
                type="password"
                wire:model="password"
                autocomplete="current-password"
                required
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
            @error('password')
                <p id="password-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center gap-2">
            <input
                id="remember"
                type="checkbox"
                wire:model="remember"
                class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
            >
            <label for="remember" class="text-sm text-slate-700">{{ __('auth.remember') }}</label>
        </div>

        <button
            type="submit"
            wire:loading.attr="disabled"
            class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-60"
        >
            {{ __('auth.login') }}
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">
        {{ __('auth.no_account') }}
        <a href="{{ route('register', ['locale' => $locale]) }}" class="font-medium text-indigo-700 hover:text-indigo-900">
            {{ __('auth.register') }}
        </a>
    </p>
</div>
