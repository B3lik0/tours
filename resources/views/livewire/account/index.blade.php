<div class="space-y-8">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ __('account.title') }}</h1>
        <p class="mt-1 text-sm text-slate-600">{{ auth()->user()->name }} · {{ auth()->user()->email }}</p>
    </div>

    @unless (auth()->user()->hasVerifiedEmail())
        <div class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">
            {{ __('account.unverified_notice') }}
            <a href="{{ route('verification.notice', ['locale' => $locale]) }}" class="font-medium underline">
                {{ __('auth.resend_verification') }}
            </a>
        </div>
    @endunless

    @if ($status)
        <p class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ $status }}</p>
    @endif

    <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8" aria-labelledby="profile-title">
        <h2 id="profile-title" class="text-lg font-semibold text-slate-900">{{ __('account.profile_title') }}</h2>
        <p class="mt-1 text-sm text-slate-600">{{ __('account.profile_description') }}</p>

        <form wire:submit="updateProfile" class="mt-6 space-y-5" novalidate>
            <div>
                <label for="name" class="block text-sm font-medium text-slate-700">{{ __('account.name') }}</label>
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
                <label for="email" class="block text-sm font-medium text-slate-700">{{ __('account.email') }}</label>
                <input
                    id="email"
                    type="email"
                    value="{{ auth()->user()->email }}"
                    readonly
                    class="mt-1 block w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-slate-600"
                    aria-describedby="email-readonly-hint"
                >
                <p id="email-readonly-hint" class="mt-1 text-xs text-slate-500">
                    {{ __('auth.email') }}
                </p>
            </div>

            <div>
                <label for="language" class="block text-sm font-medium text-slate-700">{{ __('account.language') }}</label>
                <select
                    id="language"
                    wire:model="language"
                    @error('language') aria-invalid="true" aria-describedby="language-error" @enderror
                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                    <option value="es">{{ __('account.languages.es') }}</option>
                    <option value="en">{{ __('account.languages.en') }}</option>
                </select>
                @error('language')
                    <p id="language-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-60"
            >
                {{ __('account.save') }}
            </button>
        </form>
    </section>

    <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8" aria-labelledby="password-title">
        <h2 id="password-title" class="text-lg font-semibold text-slate-900">{{ __('account.password_title') }}</h2>
        <p class="mt-1 text-sm text-slate-600">{{ __('account.password_description') }}</p>

        <form wire:submit="updatePassword" class="mt-6 space-y-5" novalidate>
            <div>
                <label for="current_password" class="block text-sm font-medium text-slate-700">{{ __('account.current_password') }}</label>
                <input
                    id="current_password"
                    type="password"
                    wire:model="current_password"
                    autocomplete="current-password"
                    required
                    @error('current_password') aria-invalid="true" aria-describedby="current-password-error" @enderror
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                @error('current_password')
                    <p id="current-password-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="new_password" class="block text-sm font-medium text-slate-700">{{ __('account.new_password') }}</label>
                <input
                    id="new_password"
                    type="password"
                    wire:model="password"
                    autocomplete="new-password"
                    required
                    aria-describedby="new-password-hint @error('password') new-password-error @enderror"
                    @error('password') aria-invalid="true" @enderror
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                <p id="new-password-hint" class="mt-1 text-xs text-slate-500">{{ __('auth.password_hint') }}</p>
                @error('password')
                    <p id="new-password-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-700">{{ __('account.confirm_password') }}</label>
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

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-500 focus-visible:ring-offset-2 disabled:opacity-60"
            >
                {{ __('account.update_password') }}
            </button>
        </form>
    </section>

    <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8" aria-labelledby="bookings-title">
        <h2 id="bookings-title" class="text-lg font-semibold text-slate-900">{{ __('account.bookings_title') }}</h2>
        <p class="mt-2 text-sm text-slate-600">{{ __('account.bookings_empty') }}</p>
    </section>
</div>
