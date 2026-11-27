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

{{ __('mail.order_confirmation.title') }}

{{ __('mail.order_confirmation.greeting', ['name' => $order->contact_name]) }}

{{ __('mail.order_confirmation.intro') }}

{{ __('mail.common.booking_code') }}: {{ $order->booking_code }}

@foreach ($order->items as $item)
@php($tour = $item->departure->tour)

{{ \App\Services\TourContent::field($tour, 'name', $order->locale) ?? $tour->slug }}
{{ __('mail.common.date_time', [
    'date' => \App\Services\Format::date($item->departure->starts_at, $tour->timezone),
    'time' => \App\Services\Format::time($item->departure->starts_at, $tour->timezone),
]) }}

{{ __('mail.common.participants') }}:
@foreach ($item->lines as $line)
- {{ __('mail.common.participant_line', ['name' => \App\Services\TourContent::categoryName($line->category, $order->locale) ?: $line->name, 'quantity' => $line->quantity]) }}. {{ __('mail.common.unit_price', ['amount' => \App\Services\Currency::format($line->public_price, $order->moneda_codigo)]) }}. {{ __('mail.common.line_total', ['amount' => \App\Services\Currency::format($line->public_price * $line->quantity, $order->moneda_codigo)]) }}
@endforeach

@php($meetingPoint = \App\Services\TourContent::field($tour, 'meeting_point', $order->locale))
@if ($meetingPoint !== null)
{{ __('mail.order_confirmation.meeting_point') }}: {{ $meetingPoint }}
@endif

@php($arrival = \App\Services\TourContent::field($tour, 'arrival_instructions', $order->locale))
@if ($arrival !== null)
{{ __('mail.order_confirmation.arrival') }}: {{ $arrival }}
@endif

{{ __('mail.order_confirmation.cancellation') }}: {{ __('mail.order_confirmation.cancellation_policy', ['hours' => $tour->cancellation_hours]) }}
@endforeach

{{ __('mail.common.total') }}: {{ \App\Services\Currency::format($order->total, $order->moneda_codigo) }}

{{ __('mail.common.price_note') }}

@if ($tourGroups->isNotEmpty())
{{ __('mail.order_confirmation.warnings') }}
@foreach ($tourGroups as $group)
{{ \App\Services\TourContent::field($group['tour'], 'name', $order->locale) ?? $group['tour']->slug }}
@foreach ($group['warnings'] as $warning)
- {{ $warning['text'] }}@if ($warning['amount'] !== null) {{ __('mail.order_confirmation.warning_amount', ['amount' => \App\Services\Currency::format($warning['amount'], (string) ($warning['currency'] ?? $order->moneda_codigo))]) }}@endif
@endforeach
@endforeach
@endif

{{ __('mail.order_confirmation.link_hint') }}
{{ $confirmationUrl }}

{{ __('mail.order_confirmation.closing') }}

--
{{ __('mail.order_confirmation.footer', ['app' => config('app.name')]) }}
