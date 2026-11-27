{{ __('mail.internal_new_booking.title') }}

{{ __('mail.internal_new_booking.intro') }}

{{ __('mail.common.booking_code') }}: {{ $order->booking_code }}
{{ __('mail.common.paid_total') }}: {{ \App\Services\Currency::format($order->total, $order->moneda_codigo) }}

{{ __('mail.internal_new_booking.contact') }}:
- {{ __('mail.internal_new_booking.name') }}: {{ $order->contact_name }}
- {{ __('mail.internal_new_booking.email') }}: {{ $order->contact_email }}
@if ($order->contact_phone !== null)
- {{ __('mail.internal_new_booking.phone') }}: {{ $order->contact_phone }}
@endif

{{ __('mail.internal_new_booking.tours') }}:
@foreach ($order->items as $item)
@php($tour = $item->departure->tour)
{{ \App\Services\TourContent::field($tour, 'name', $order->locale) ?? $tour->slug }}
{{ __('mail.common.date_time', [
    'date' => \App\Services\Format::date($item->departure->starts_at, $tour->timezone),
    'time' => \App\Services\Format::time($item->departure->starts_at, $tour->timezone),
]) }}
@foreach ($item->lines as $line)
- {{ __('mail.common.participant_line', ['name' => \App\Services\TourContent::categoryName($line->category, $order->locale) ?: $line->name, 'quantity' => $line->quantity]) }}
@endforeach
@endforeach

{{ __('mail.internal_new_booking.admin_note') }}
{{ $adminUrl }}

--
{{ __('mail.internal_new_booking.footer') }}
