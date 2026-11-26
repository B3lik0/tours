<div class="mx-auto w-full max-w-md rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8">
    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ __('auth.verify_title') }}</h1>
    <p class="mt-2 text-sm text-slate-600">
        {{ __('auth.verify_intro', ['email' => auth()->user()->email]) }}
    </p>
    <p class="mt-2 text-sm text-slate-600">{{ __('auth.verify_help') }}</p>

    @if (session('status'))
        <p class="mt-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            {{ session('status') }}
        </p>
    @endif

    @error('email')
        <p class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $message }}</p>
    @enderror

    <form method="POST" action="{{ route('verification.send', ['locale' => $locale]) }}" class="mt-6">
        @csrf
        <button
            type="submit"
            class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2"
        >
            {{ __('auth.resend_verification') }}
        </button>
    </form>

    <form method="POST" action="{{ route('logout', ['locale' => $locale]) }}" class="mt-4">
        @csrf
        <button type="submit" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
            {{ __('auth.logout') }}
        </button>
    </form>
</div>
