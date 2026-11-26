<div class="mx-auto w-full max-w-md rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8">
    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ __('auth.forgot_title') }}</h1>
    <p class="mt-2 text-sm text-slate-600">{{ __('auth.forgot_subtitle') }}</p>

    @if (session('status'))
        <p class="mt-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            {{ session('status') }}
        </p>
    @endif

    <form method="POST" action="{{ route('password.email', ['locale' => $locale]) }}" class="mt-6 space-y-5" novalidate>
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">{{ __('auth.email') }}</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                autocomplete="email"
                required
                autofocus
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
            @error('email')
                <p id="email-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <button
            type="submit"
            class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2"
        >
            {{ __('auth.send_reset_link') }}
        </button>
    </form>

    <p class="mt-6 text-center text-sm">
        <a href="{{ route('login', ['locale' => $locale]) }}" class="font-medium text-indigo-700 hover:text-indigo-900">
            {{ __('auth.back_to_login') }}
        </a>
    </p>
</div>
