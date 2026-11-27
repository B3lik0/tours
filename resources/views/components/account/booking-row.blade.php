@props(['ticket'])

@php
    $tones = [
        'amber' => 'border border-amber-300 bg-amber-100 text-amber-950',
        'green' => 'border border-emerald-300 bg-emerald-100 text-emerald-950',
        'slate' => 'border border-slate-300 bg-slate-100 text-slate-800',
        'red' => 'border border-red-300 bg-red-100 text-red-950',
    ];

    $tone = $tones[$ticket->statusTone] ?? $tones['slate'];

    $participants = [];

    foreach ($ticket->groups as $group) {
        foreach ($group['participants'] as $participant) {
            $participants[$participant['name']] = ($participants[$participant['name']] ?? 0) + $participant['quantity'];
        }
    }
@endphp

<li class="rounded-xl border border-slate-200 bg-slate-50/60 p-5 sm:p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            @foreach ($ticket->groups as $group)
                <div @class(['mt-2 border-t border-slate-200 pt-2' => ! $loop->first])>
                    <h4 class="break-words text-lg font-semibold text-slate-900">{{ $group['tour_name'] }}</h4>
                    <p class="mt-1 text-base text-slate-600">
                        <time datetime="{{ $group['starts_at'] }}">{{ $group['date'] }}</time>
                        · {{ $group['time'] }}
                        <span class="text-xs text-slate-500">({{ $group['timezone'] }})</span>
                    </p>
                </div>
            @endforeach
        </div>

        <span class="inline-flex items-center rounded-full px-3 py-1 text-sm font-semibold {{ $tone }}">
            {{ $ticket->statusLabel }}
        </span>
    </div>

    @if ($participants !== [])
        <p class="mt-4 text-base text-slate-700">
            <span class="sr-only">{{ __('account.bookings.participants') }}: </span>
            @foreach ($participants as $name => $quantity)
                {{ $quantity }} × {{ $name }}@if (! $loop->last) · @endif
            @endforeach
        </p>
    @endif

    <div class="mt-4 flex flex-wrap items-end justify-between gap-3 border-t border-slate-200 pt-4">
        <div class="text-base text-slate-600">
            <p>
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('account.bookings.booking_code') }}:</span>
                <span class="font-mono font-semibold text-slate-900">{{ $ticket->bookingCode }}</span>
            </p>
            <p class="mt-1 text-xl font-semibold text-slate-900">{{ \App\Services\Currency::format($ticket->total, $ticket->currency) }}</p>
        </div>

        <a
            href="{{ route('account.booking', ['locale' => app()->getLocale(), 'bookingCode' => $ticket->bookingCode]) }}"
            class="rounded-lg border border-teal-700 px-4 py-2.5 text-sm font-semibold text-teal-800 hover:bg-teal-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
        >
            {{ __('account.bookings.view_ticket') }}
        </a>
    </div>
</li>
