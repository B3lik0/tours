@props(['ticket' => null, 'order' => null])

@php
    $ticket ??= \App\Services\Checkout\TicketData::fromOrder($order);

    $statusTones = [
        'amber' => 'border border-amber-300 bg-amber-100 text-amber-950',
        'green' => 'border border-emerald-300 bg-emerald-100 text-emerald-950',
        'slate' => 'border border-slate-300 bg-slate-100 text-slate-800',
        'red' => 'border border-red-300 bg-red-100 text-red-950',
    ];

    $tone = $statusTones[$ticket->statusTone] ?? $statusTones['slate'];
    $multipleGroups = count($ticket->groups) > 1;
@endphp

<article
    {{ $attributes->merge(['class' => 'ticket relative w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-lg shadow-slate-200/60 print:break-inside-avoid print:shadow-none']) }}
    aria-label="{{ __('checkout.ticket.aria') }}"
>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-teal-800">{{ $ticket->brand }}</p>
        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $tone }}">
            {{ $ticket->statusLabel }}
        </span>
    </div>

    <div class="space-y-5 px-5 py-6 sm:px-6">
        @forelse ($ticket->groups as $group)
            <section @class(['border-t border-slate-100 pt-5' => ! $loop->first])>
                <h2 class="break-words text-xl font-semibold tracking-tight text-slate-900">{{ $group['tour_name'] }}</h2>

                <dl class="mt-3">
                    <div>
                        <dt class="sr-only">{{ __('checkout.ticket.date') }}</dt>
                        <dd class="text-sm font-medium text-slate-700">
                            <time datetime="{{ $group['starts_at'] }}">{{ $group['date'] }}</time>
                        </dd>
                    </div>
                    <div class="mt-1 flex flex-wrap items-baseline gap-x-2">
                        <dt class="sr-only">{{ __('checkout.ticket.start_time') }}</dt>
                        <dd class="text-2xl font-semibold leading-none tabular-nums text-slate-900">{{ $group['time'] }}</dd>
                        <dd class="text-xs text-slate-500">
                            <span class="sr-only">{{ __('checkout.ticket.timezone') }}: </span>{{ $group['timezone'] }}
                        </dd>
                    </div>
                </dl>

                @if ($group['meeting_point'] !== null)
                    <dl class="mt-3 text-sm text-slate-700">
                        <div class="flex items-start gap-1.5">
                            <dt class="sr-only">{{ __('checkout.ticket.meeting_point') }}</dt>
                            <dd class="flex min-w-0 items-start gap-1.5">
                                <svg class="mt-0.5 size-4 shrink-0 text-teal-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M9.69 18.933l.003.001C9.89 19.02 10 19 10 19s.11.02.308-.066l.002-.001.006-.003.018-.008a5.741 5.741 0 00.281-.14c.186-.096.446-.24.757-.433.62-.384 1.445-.966 2.274-1.765C15.302 14.988 17 12.493 17 9A7 7 0 103 9c0 3.492 1.698 5.988 3.355 7.584a13.731 13.731 0 002.273 1.765 11.842 11.842 0 00.976.544l.062.029.018.008.006.003zM10 11.25a2.25 2.25 0 100-4.5 2.25 2.25 0 000 4.5z" clip-rule="evenodd" />
                                </svg>
                                <span class="break-words">{{ $group['meeting_point'] }}</span>
                            </dd>
                        </div>
                    </dl>
                @endif
            </section>
        @empty
            <p class="text-sm text-slate-600">{{ __('checkout.ticket.empty') }}</p>
        @endforelse
    </div>

    <div class="relative py-5" aria-hidden="true">
        <div class="border-t border-dashed border-slate-300"></div>
        <span class="ticket-notch absolute -left-3 top-1/2 size-6 -translate-y-1/2 rounded-full bg-slate-50"></span>
        <span class="ticket-notch absolute -right-3 top-1/2 size-6 -translate-y-1/2 rounded-full bg-slate-50"></span>
    </div>

    <div class="px-5 py-6 sm:px-6">
        <h3 class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">{{ __('checkout.ticket.participants') }}</h3>

        <div class="mt-3 space-y-4">
            @foreach ($ticket->groups as $group)
                <div>
                    @if ($multipleGroups)
                        <p class="text-xs font-semibold text-slate-600">{{ $group['date'] }} · {{ $group['time'] }}</p>
                    @endif
                    <dl class="mt-1 space-y-2 text-sm">
                        @foreach ($group['participants'] as $participant)
                            <div class="flex items-baseline justify-between gap-3">
                                <dt class="min-w-0 break-words text-slate-700">
                                    {{ $participant['name'] }}
                                    <span class="whitespace-nowrap tabular-nums">× {{ $participant['quantity'] }}</span>
                                </dt>
                                <dd class="shrink-0 font-medium tabular-nums text-slate-900">{{ \App\Services\Currency::format($participant['subtotal'], $ticket->currency) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endforeach
        </div>

        <div class="mt-5 flex items-baseline justify-between gap-3 border-t border-slate-200 pt-4">
            <span class="text-base font-semibold text-slate-900">{{ __('checkout.ticket.total') }}</span>
            <span class="text-xl font-bold tabular-nums text-slate-900">{{ \App\Services\Currency::format($ticket->total, $ticket->currency) }}</span>
        </div>
        <p class="mt-2 text-xs text-slate-500">{{ __('checkout.currency_note', ['currency' => $ticket->currency]) }}</p>
        <p class="mt-1 text-xs text-slate-500">{{ __('checkout.currency_refund_note', ['currency' => $ticket->currency]) }}</p>
    </div>

    @if ($ticket->warningGroups !== [])
        <div class="border-t border-amber-200 bg-amber-50 px-5 py-4 sm:px-6">
            <h3 class="text-xs font-semibold uppercase tracking-[0.16em] text-amber-900">{{ __('checkout.warnings_title') }}</h3>

            <ul class="mt-2 space-y-2 text-xs leading-relaxed text-amber-950">
                @foreach ($ticket->warningGroups as $group)
                    @foreach ($group['warnings'] as $warning)
                        <li>
                            @if ($multipleGroups)
                                <span class="font-semibold">{{ $group['tour_name'] }}:</span>
                            @endif
                            {{ $warning['text'] }}
                            @if ($warning['amount'] !== null)
                                <span class="block font-medium">
                                    {{ __('checkout.warning_amount', ['amount' => AppServicesCurrency::format($warning['amount'], (string) ($warning['currency'] ?? $ticket->currency))]) }}
                                </span>
                            @endif
                        </li>
                    @endforeach
                @endforeach
            </ul>
        </div>
    @endif

    <div class="border-t border-slate-200 bg-slate-50 px-5 py-6 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">{{ __('checkout.ticket.booking_code') }}</p>
                <p class="mt-1 break-all font-mono text-xl font-bold tracking-[0.18em] text-slate-900 sm:text-2xl">{{ $ticket->bookingCode ?? '—' }}</p>
            </div>

            @if ($ticket->contactName !== '' || $ticket->contactEmail !== '')
                <div class="min-w-0 text-sm text-slate-600">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">{{ __('checkout.ticket.contact') }}</p>
                    @if ($ticket->contactName !== '')
                        <p class="mt-1 break-words font-medium text-slate-900">{{ $ticket->contactName }}</p>
                    @endif
                    @if ($ticket->contactEmail !== '')
                        <p class="break-all">{{ $ticket->contactEmail }}</p>
                    @endif
                </div>
            @endif
        </div>
    </div>
</article>

