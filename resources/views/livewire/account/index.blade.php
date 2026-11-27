@php($user = auth()->user())

<div
    class="space-y-8"
    x-data="{
        open: @entangle('showPasswordModal'),
        wasOpen: false,
        init() {
            this.$watch('open', (value) => {
                if (value) {
                    this.$nextTick(() => this.$refs.currentPassword?.focus());
                } else if (this.wasOpen) {
                    this.$nextTick(() => this.$refs.passwordTrigger?.focus());
                }

                this.wasOpen = value;
            });
        },
        close() {
            $wire.closePasswordModal();
        },
        trapFocus(event) {
            const focusable = Array.from(
                this.$refs.passwordDialog.querySelectorAll('button:not([disabled]), input:not([disabled]), a[href]')
            ).filter((element) => element.offsetParent !== null);

            if (focusable.length === 0) {
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (! event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    }"
    @keydown.escape.window="if (open) close()"
>
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ __('account.title') }}</h1>
        <p class="mt-1 text-sm text-slate-600">{{ $user->name }} · {{ $user->email }}</p>
    </div>

    @unless ($user->hasVerifiedEmail())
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

    <div class="grid gap-6 md:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] md:items-start">
        <div class="space-y-6">
            <section class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200" aria-labelledby="profile-title">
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
                            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600"
                        >
                        @error('name')
                            <p id="name-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700">{{ __('account.email') }}</label>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <input
                                id="email"
                                type="email"
                                value="{{ $user->email }}"
                                readonly
                                class="block w-full basis-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-slate-600"
                                aria-describedby="email-readonly-hint"
                            >
                            @if ($user->hasVerifiedEmail())
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-900">
                                    <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M16.704 5.293a1 1 0 010 1.414l-7.5 7.5a1 1 0 01-1.414 0l-3.5-3.5a1 1 0 111.414-1.414L8.5 11.086l6.793-6.793a1 1 0 011.414 0z" clip-rule="evenodd" />
                                    </svg>
                                    {{ __('account.verified_badge') }}
                                </span>
                            @endif
                        </div>
                        <p id="email-readonly-hint" class="mt-1 text-xs text-slate-500">{{ __('auth.email') }}</p>
                    </div>

                    <div>
                        <label for="language" class="block text-sm font-medium text-slate-700">{{ __('account.language') }}</label>
                        <select
                            id="language"
                            wire:model="language"
                            @error('language') aria-invalid="true" aria-describedby="language-error" @enderror
                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600"
                        >
                            <option value="es">{{ __('account.languages.es') }}</option>
                            <option value="en">{{ __('account.languages.en') }}</option>
                        </select>
                        @error('language')
                            <p id="language-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-slate-700">{{ __('account.phone') }}</label>
                        <input
                            id="phone"
                            type="tel"
                            wire:model="phone"
                            autocomplete="tel"
                            aria-describedby="phone-hint @error('phone') phone-error @enderror"
                            @error('phone') aria-invalid="true" @enderror
                            class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600"
                        >
                        <p id="phone-hint" class="mt-1 text-xs text-slate-500">{{ __('account.phone_hint') }}</p>
                        @error('phone')
                            <p id="phone-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 disabled:opacity-60"
                    >
                        {{ __('account.save') }}
                    </button>
                </form>
            </section>

            <section class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200" aria-labelledby="security-title">
                <h2 id="security-title" class="text-lg font-semibold text-slate-900">{{ __('account.security_title') }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ __('account.security_description') }}</p>

                <button
                    type="button"
                    x-ref="passwordTrigger"
                    wire:click="openPasswordModal"
                    class="mt-4 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
                >
                    {{ __('account.change_password') }}
                </button>
            </section>
        </div>

        <section class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200" aria-labelledby="bookings-title">
            <h2 id="bookings-title" class="text-lg font-semibold text-slate-900">{{ __('account.bookings_title') }}</h2>

            @if ($bookings->total() === 0)
                <p class="mt-2 text-sm text-slate-600">{{ __('account.bookings_empty') }}</p>
            @else
                @foreach (['upcoming', 'past', 'cancelled'] as $group)
                    @if ($bookingGroups[$group] !== [])
                        <div class="mt-6">
                            <h3 class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">{{ __('account.bookings.'.$group) }}</h3>
                            <ul role="list" class="mt-3 space-y-3">
                                @foreach ($bookingGroups[$group] as $ticket)
                                    <x-account.booking-row :ticket="$ticket" />
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach

                <div class="mt-6">
                    {{ $bookings->links() }}
                </div>
            @endif
        </section>
    </div>

    <div
        x-show="open"
        x-ref="passwordDialog"
        style="display: none"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="password-dialog-title"
        aria-describedby="password-dialog-description"
        @keydown.tab="trapFocus($event)"
    >
        <div class="absolute inset-0 bg-slate-900/60" @click="close()" aria-hidden="true"></div>

        <div class="relative w-full max-w-md rounded-xl bg-white p-6 shadow-xl ring-1 ring-slate-200" @click.stop>
            <div class="flex items-start justify-between gap-4">
                <h2 id="password-dialog-title" class="text-lg font-semibold text-slate-900">{{ __('account.password_modal_title') }}</h2>
                <button
                    type="button"
                    @click="close()"
                    aria-label="{{ __('account.close_modal') }}"
                    class="-mr-1 -mt-1 rounded p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
                >
                    <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                    </svg>
                </button>
            </div>

            <p id="password-dialog-description" class="mt-1 text-sm text-slate-600">{{ __('account.password_description') }}</p>

            <form wire:submit="updatePassword" class="mt-5 space-y-4" novalidate>
                <div>
                    <label for="current_password" class="block text-sm font-medium text-slate-700">{{ __('account.current_password') }}</label>
                    <input
                        id="current_password"
                        type="password"
                        wire:model="current_password"
                        x-ref="currentPassword"
                        autocomplete="current-password"
                        required
                        @error('current_password') aria-invalid="true" aria-describedby="current-password-error" @enderror
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600"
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
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600"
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
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600"
                    >
                    @error('password_confirmation')
                        <p id="password-confirmation-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap justify-end gap-3 pt-1">
                    <button
                        type="button"
                        @click="close()"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
                    >
                        {{ __('account.cancel') }}
                    </button>
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 disabled:opacity-60"
                    >
                        {{ __('account.update_password') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
