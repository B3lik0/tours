<div class="mx-auto w-full max-w-md rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8">
    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ __('auth.register_title') }}</h1>
    <p class="mt-2 text-sm text-slate-600">{{ __('auth.register_subtitle') }}</p>

    <form wire:submit="register" class="mt-6 space-y-5" novalidate>
        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">{{ __('auth.name') }}</label>
            <input
                id="name"
                type="text"
                wire:model="name"
                autocomplete="name"
                required
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
            @error('name')
                <p id="name-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror
        </div>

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
            <label for="password" class="block text-sm font-medium text-slate-700">{{ __('auth.password') }}</label>
            <input
                id="password"
                type="password"
                wire:model="password"
                autocomplete="new-password"
                required
                aria-describedby="password-hint @error('password') password-error @enderror"
                @error('password') aria-invalid="true" @enderror
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
            <p id="password-hint" class="mt-1 text-xs text-slate-500">{{ __('auth.password_hint') }}</p>
            @error('password')
                <p id="password-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-700">{{ __('auth.password_confirmation') }}</label>
            <input
                id="password_confirmation"
                type="password"
                wire:model="password_confirmation"
                autocomplete="new-password"
                required
                @error('password_confirmation') aria-invalid="true" aria-describedby="password-confirmation-error" @enderror
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
            @error('password_confirmation')
                <p id="password-confirmation-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="flex items-start gap-2">
                <input
                    id="terms"
                    type="checkbox"
                    wire:model="terms"
                    required
                    @error('terms') aria-invalid="true" aria-describedby="terms-error" @enderror
                    class="mt-0.5 size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                >
                <label for="terms" class="text-sm text-slate-700">{{ __('auth.terms') }}</label>
            </div>
            @error('terms')
                <p id="terms-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <button
            type="submit"
            wire:loading.attr="disabled"
            class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-60"
        >
            {{ __('auth.register') }}
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">
        {{ __('auth.have_account') }}
        <a href="{{ route('login', ['locale' => $locale]) }}" class="font-medium text-indigo-700 hover:text-indigo-900">
            {{ __('auth.login') }}
        </a>
    </p>
</div>
