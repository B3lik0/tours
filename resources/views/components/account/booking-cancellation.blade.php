@props(['cancellation', 'modalItem' => null, 'notice' => '', 'noticeTone' => 'success'])

@php
    $locale = app()->getLocale();

    $tone = match ($noticeTone) {
        'error' => 'bg-red-50 text-red-800',
        'warning' => 'bg-amber-50 text-amber-900',
        default => 'bg-emerald-50 text-emerald-800',
    };

    $focusRing = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700';
@endphp

<div
    x-data="{
        open: @entangle('showCancelModal'),
        trigger: null,
        wasOpen: false,
        init() {
            this.$watch('open', (value) => {
                if (value) {
                    this.$nextTick(() => this.$refs.cancelDialog?.focus());
                } else if (this.wasOpen) {
                    this.$nextTick(() => {
                        if (this.trigger?.isConnected) {
                            this.trigger.focus();
                        } else {
                            this.$refs.cancelStatus?.focus();
                        }
                    });
                }

                this.wasOpen = value;
            });
        },
        openFor(id, element) {
            this.trigger = element;
            $wire.openCancelModal(id);
        },
        close() {
            $wire.closeCancelModal();
        },
        trapFocus(event) {
            const focusable = Array.from(
                this.$refs.cancelDialog.querySelectorAll('button:not([disabled]), a[href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]')
            ).filter((element) => element.offsetParent !== null && element.getAttribute('tabindex') !== '-1');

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
    @if ($cancellation['items'] !== [])
        <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm shadow-slate-200/60" aria-labelledby="account-cancel-title">
            <h2 id="account-cancel-title" class="text-sm font-semibold text-slate-900">{{ __('account.cancellation.title') }}</h2>
            <p class="mt-1 text-xs text-slate-600">{{ __('account.cancellation.description') }}</p>

            @if ($notice !== '')
                <p x-ref="cancelStatus" tabindex="-1" class="mt-3 rounded-lg px-3 py-2 text-sm {{ $tone }} focus:outline-none" role="status">{{ $notice }}</p>
            @endif

            <ul role="list" class="mt-3 space-y-4">
                @foreach ($cancellation['items'] as $row)
                    <li @class(['border-t border-slate-100 pt-4' => ! $loop->first])>
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <p class="min-w-0 break-words text-sm font-semibold text-slate-900">{{ $row['tour_name'] }}</p>

                            @if ($row['cancelled'])
                                <span class="inline-flex shrink-0 items-center rounded-full border border-slate-300 bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-800">
                                    {{ __('account.cancellation.cancelled') }}
                                </span>
                            @endif
                        </div>

                        <p class="mt-1 text-sm text-slate-700">
                            <time datetime="{{ $row['starts_at'] }}">{{ $row['date'] }}</time>
                            · {{ $row['time'] }}
                            <span class="text-xs text-slate-500">({{ $row['timezone'] }})</span>
                        </p>

                        @if ($row['cancelled'])
                            @if ($row['refund'] !== null)
                                <p class="mt-2 text-xs text-slate-600">
                                    {{ __('account.cancellation.refund_status.'.$row['refund']['status']) }}
                                    · {{ $row['refund']['amount_formatted'] }}
                                </p>
                            @endif
                        @elseif ($row['reason'] === 'eligible')
                            <p class="mt-2 text-sm text-slate-700">
                                {{ __('account.cancellation.refund_amount') }}:
                                <span class="font-semibold tabular-nums text-slate-900">{{ $row['amount_formatted'] }}</span>
                            </p>

                            <button
                                type="button"
                                @click="openFor({{ $row['id'] }}, $el)"
                                class="mt-3 rounded-lg border border-teal-700 bg-white px-4 py-2.5 text-sm font-semibold text-teal-800 hover:bg-teal-50 {{ $focusRing }}"
                            >
                                {{ __('account.cancellation.button') }}
                            </button>
                        @elseif ($row['reason'] === 'within_window')
                            <p class="mt-2 text-sm text-slate-600">
                                {{ __('account.cancellation.within_window', ['hours' => $row['cancellation_hours']]) }}
                            </p>
                            <a
                                href="{{ route('contact', ['locale' => $locale]) }}"
                                class="mt-2 inline-flex rounded text-sm font-semibold text-teal-800 underline hover:text-teal-900 {{ $focusRing }}"
                            >
                                {{ __('account.cancellation.contact') }}
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($modalItem !== null)
        <div
            x-show="open"
            style="display: none"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="cancel-dialog-title"
            aria-describedby="cancel-dialog-description cancel-dialog-refund-note"
        >
            <div class="absolute inset-0 bg-slate-900/60" @click="close()" aria-hidden="true"></div>

            <div
                x-ref="cancelDialog"
                tabindex="-1"
                class="relative max-h-full w-full max-w-md overflow-y-auto rounded-xl bg-white p-6 shadow-xl ring-1 ring-slate-200 focus:outline-none"
                @click.stop
                @keydown.tab="trapFocus($event)"
            >
                <div class="flex items-start justify-between gap-4">
                    <h2 id="cancel-dialog-title" class="text-lg font-semibold text-slate-900">{{ __('account.cancellation.modal_title') }}</h2>
                    <button
                        type="button"
                        @click="close()"
                        aria-label="{{ __('account.close_modal') }}"
                        class="-mr-1 -mt-1 rounded p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-700 {{ $focusRing }}"
                    >
                        <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                        </svg>
                    </button>
                </div>

                <p id="cancel-dialog-description" class="mt-1 text-sm text-slate-600">{{ __('account.cancellation.modal_description') }}</p>

                <dl class="mt-4 space-y-2 rounded-lg bg-slate-50 px-4 py-3 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">{{ __('account.cancellation.tour') }}</dt>
                        <dd class="break-words font-medium text-slate-900">{{ $modalItem['tour_name'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">{{ __('account.cancellation.date') }}</dt>
                        <dd class="text-slate-900">
                            <time datetime="{{ $modalItem['starts_at'] }}">{{ $modalItem['date'] }} · {{ $modalItem['time'] }}</time>
                            <span class="text-xs text-slate-500">({{ $modalItem['timezone'] }})</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">{{ __('account.cancellation.refund_amount') }}</dt>
                        <dd class="font-semibold tabular-nums text-slate-900">{{ $modalItem['amount_formatted'] }}</dd>
                    </div>
                </dl>

                <p id="cancel-dialog-refund-note" class="mt-4 text-sm leading-relaxed text-slate-600">{{ __('account.cancellation.refund_note') }}</p>

                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <button
                        type="button"
                        @click="close()"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 {{ $focusRing }}"
                    >
                        {{ __('account.cancellation.back') }}
                    </button>
                    <button
                        type="button"
                        wire:click="cancelItem({{ $modalItem['id'] }})"
                        wire:loading.attr="disabled"
                        wire:target="cancelItem"
                        class="rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-800 disabled:opacity-60 {{ $focusRing }}"
                    >
                        {{ __('account.cancellation.confirm') }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
