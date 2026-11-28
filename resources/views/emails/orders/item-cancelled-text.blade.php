{{ __('mail.item_cancelled.title') }}

{{ __('mail.item_cancelled.greeting', ['name' => $order->contact_name]) }}

{{ __('mail.item_cancelled.intro') }}

{{ __('mail.item_cancelled.tour') }}: {{ $tourName }}
{{ __('mail.item_cancelled.date_time', ['date' => $date, 'time' => $time]) }} ({{ $timezone }})
{{ __('mail.common.booking_code') }}: {{ $order->booking_code }}

{{ __('mail.item_cancelled.refund_title') }}
@if ($refundStatus === 'none')
{{ __('mail.item_cancelled.no_refund') }}
@elseif ($refundStatus === 'completed')
{{ __('mail.item_cancelled.refund_completed', ['amount' => $refundAmountFormatted]) }}
@else
{{ __('mail.item_cancelled.refund_processing', ['amount' => $refundAmountFormatted]) }}
@endif
@if ($refundStatus !== 'none')
{{ __('mail.item_cancelled.refund_timing') }}
@endif

{{ __('mail.item_cancelled.link_hint') }}
{{ $bookingUrl }}

{{ __('mail.item_cancelled.closing') }}

--
{{ __('mail.item_cancelled.footer', ['app' => config('app.name')]) }}
