@extends('emails.orders.layout')

@section('title', __('mail.order_confirmation.title'))
@section('preheader', __('mail.order_confirmation.preheader', ['code' => $order->booking_code]))

@section('content')
    @php
        $tourGroups = $order->items
            ->map(fn ($item) => $item->departure->tour)
            ->unique('id')
            ->map(fn ($tour) => [
                'tour' => $tour,
                'warnings' => $tour->warnings
                    ->sortBy('position')
                    ->map(fn ($warning) => [
                        'text' => \App\Services\TourContent::warningText($warning, $order->locale),
                        'amount' => $warning->amount,
                        'currency' => $warning->moneda_codigo,
                    ])
                    ->filter(fn ($warning) => $warning['text'] !== null)
                    ->values(),
            ])
            ->filter(fn ($group) => $group['warnings']->isNotEmpty());
    @endphp

    <h1 style="margin:0 0 16px;font-size:26px;line-height:1.25;">{{ __('mail.order_confirmation.title') }}</h1>

    <p style="margin:0 0 8px;">{{ __('mail.order_confirmation.greeting', ['name' => $order->contact_name]) }}</p>
    <p style="margin:0 0 24px;">{{ __('mail.order_confirmation.intro') }}</p>

    <p style="margin:0 0 24px;">
        <strong>{{ __('mail.common.booking_code') }}:</strong>
        <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:18px;font-weight:bold;">{{ $order->booking_code }}</span>
    </p>

    @foreach ($order->items as $item)
        @php($tour = $item->departure->tour)
        <section style="margin:0 0 24px;padding:16px;border:1px solid #cbd5e1;border-radius:8px;">
            <h2 style="margin:0 0 8px;font-size:20px;">{{ \App\Services\TourContent::field($tour, 'name', $order->locale) ?? $tour->slug }}</h2>
            <p style="margin:0 0 12px;color:#334155;">
                {{ __('mail.common.date_time', [
                    'date' => \App\Services\Format::date($item->departure->starts_at, $tour->timezone),
                    'time' => \App\Services\Format::time($item->departure->starts_at, $tour->timezone),
                ]) }}
            </p>

            <h3 style="margin:0 0 8px;font-size:16px;">{{ __('mail.common.participants') }}</h3>
            <ul style="margin:0 0 12px;padding-left:20px;">
                @foreach ($item->lines as $line)
                    <li style="margin-bottom:4px;">
                        {{ __('mail.common.participant_line', ['name' => \App\Services\TourContent::categoryName($line->category, $order->locale) ?: $line->name, 'quantity' => $line->quantity]) }}.
                        {{ __('mail.common.unit_price', ['amount' => \App\Services\Currency::format($line->public_price, $order->moneda_codigo)]) }}.
                        {{ __('mail.common.line_total', ['amount' => \App\Services\Currency::format($line->public_price * $line->quantity, $order->moneda_codigo)]) }}
                    </li>
                @endforeach
            </ul>

            @php($meetingPoint = \App\Services\TourContent::field($tour, 'meeting_point', $order->locale))
            @if ($meetingPoint !== null)
                <p style="margin:0 0 8px;"><strong>{{ __('mail.order_confirmation.meeting_point') }}:</strong> {{ $meetingPoint }}</p>
            @endif

            @php($arrival = \App\Services\TourContent::field($tour, 'arrival_instructions', $order->locale))
            @if ($arrival !== null)
                <p style="margin:0 0 8px;"><strong>{{ __('mail.order_confirmation.arrival') }}:</strong> {{ $arrival }}</p>
            @endif

            <p style="margin:0;"><strong>{{ __('mail.order_confirmation.cancellation') }}:</strong>
                {{ __('mail.order_confirmation.cancellation_policy', ['hours' => $tour->cancellation_hours]) }}</p>
        </section>
    @endforeach

    <p style="margin:0 0 4px;font-size:18px;"><strong>{{ __('mail.common.total') }}:</strong> {{ \App\Services\Currency::format($order->total, $order->moneda_codigo) }}</p>
    <p style="margin:0 0 24px;font-size:12px;color:#475569;">{{ __('mail.common.price_note') }}</p>

    @if ($tourGroups->isNotEmpty())
        <section style="margin:0 0 24px;">
            <h2 style="margin:0 0 8px;font-size:20px;">{{ __('mail.order_confirmation.warnings') }}</h2>
            @foreach ($tourGroups as $group)
                <h3 style="margin:12px 0 4px;font-size:16px;">{{ \App\Services\TourContent::field($group['tour'], 'name', $order->locale) ?? $group['tour']->slug }}</h3>
                <ul style="margin:0;padding-left:20px;">
                    @foreach ($group['warnings'] as $warning)
                        <li style="margin-bottom:4px;">
                            {{ $warning['text'] }}
                            @if ($warning['amount'] !== null)
                                <span style="display:block;font-weight:bold;">{{ __('mail.order_confirmation.warning_amount', ['amount' => \App\Services\Currency::format($warning['amount'], (string) ($warning['currency'] ?? $order->moneda_codigo))]) }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </section>
    @endif

    <p style="margin:0 0 8px;">{{ __('mail.order_confirmation.link_hint') }}</p>
    <p style="margin:0 0 24px;word-break:break-all;">
        <a href="{{ $confirmationUrl }}" style="color:#0f766e;font-weight:bold;">{{ __('mail.order_confirmation.view_booking') }}</a><br>
        <span style="font-size:12px;color:#475569;">{{ $confirmationUrl }}</span>
    </p>

    <p style="margin:0;">{{ __('mail.order_confirmation.closing') }}</p>
@endsection

@section('footer', __('mail.order_confirmation.footer', ['app' => config('app.name')]))
