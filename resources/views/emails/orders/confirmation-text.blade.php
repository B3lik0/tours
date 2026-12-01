{{ __('mail.order_confirmation.title') }}

{{ __('mail.order_confirmation.greeting', ['name' => $order->contact_name]) }}

{{ __('mail.order_confirmation.intro') }}

{{ $ticket->statusLabel }} · {{ __('checkout.ticket.booking_code') }}: {{ $order->booking_code }}

@foreach ($ticket->groups as $group)
{{ $group['tour_name'] }}
{{ $group['date'] }} · {{ $group['time'] }} ({{ $group['timezone'] }})
@if ($group['meeting_point'] !== null)
{{ __('checkout.ticket.meeting_point') }}: {{ $group['meeting_point'] }}
@endif
@if ($group['arrival_instructions'] !== null)
{{ __('mail.order_confirmation.arrival') }}: {{ $group['arrival_instructions'] }}
@endif
@foreach ($group['participants'] as $participant)
- {{ $participant['name'] }} × {{ $participant['quantity'] }} — {{ \App\Services\Currency::format($participant['subtotal'], $ticket->currency) }}
@endforeach

{{ __('mail.order_confirmation.cancellation_policy', ['hours' => $group['cancellation_hours']]) }}

@endforeach
{{ __('checkout.ticket.total') }}: {{ \App\Services\Currency::format($ticket->total, $ticket->currency) }}

{{ __('mail.common.price_note') }}

@if ($ticket->warningGroups !== [])
{{ __('mail.order_confirmation.warnings') }}
@foreach ($ticket->warningGroups as $group)
{{ $group['tour_name'] }}
@foreach ($group['warnings'] as $warning)
- {{ $warning['text'] }}@if ($warning['amount'] !== null) {{ __('mail.order_confirmation.warning_amount', ['amount' => \App\Services\Currency::format($warning['amount'], (string) ($warning['currency'] ?? $ticket->currency))]) }}@endif
@endforeach
@endforeach
@endif

{{ __('mail.order_confirmation.link_hint') }}
{{ $confirmationUrl }}

{{ __('mail.order_confirmation.voucher_attached') }}

{{ __('mail.order_confirmation.invoice_hint') }} {{ route('booking.invoice', ['locale' => app()->getLocale(), 'token' => $order->public_token]) }}

@if ($ticket->calendar !== null)
{{ __('checkout.calendar.title') }}
@foreach ($ticket->calendar['google'] as $link)
{{ $link['label'] }}: {{ $link['url'] }}
@endforeach
{{ __('checkout.calendar.ics') }}: {{ $ticket->calendar['ics_url'] }}
@endif

{{ __('mail.order_confirmation.closing') }}

--
{{ __('mail.order_confirmation.footer', ['app' => config('app.name')]) }}
