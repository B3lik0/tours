{{ __('mail.internal_item_cancelled.title') }}

{{ __('mail.internal_item_cancelled.intro', ['code' => $order->booking_code]) }}

{{ __('mail.common.booking_code') }}: {{ $order->booking_code }}
{{ __('mail.internal_item_cancelled.who') }}: {{ $byCustomer ? __('mail.internal_item_cancelled.customer') : __('mail.internal_item_cancelled.admin') }}

{{ __('mail.internal_item_cancelled.contact') }}
{{ __('mail.internal_item_cancelled.name') }}: {{ $order->contact_name }}
{{ __('mail.internal_item_cancelled.email') }}: {{ $order->contact_email }}
@if ($order->contact_phone !== null)
{{ __('mail.internal_item_cancelled.phone') }}: {{ $order->contact_phone }}
@endif

{{ __('mail.internal_item_cancelled.cancelled_item') }}
{{ $tourName }}
{{ __('mail.item_cancelled.date_time', ['date' => $date, 'time' => $time]) }} ({{ $timezone }})

{{ __('mail.internal_item_cancelled.refund') }}
{{ __('mail.internal_item_cancelled.refund_amount', ['amount' => $refundAmountFormatted]) }}
{{ __('mail.internal_item_cancelled.refund_status.'.$refundStatus) }}

--
{{ __('mail.internal_item_cancelled.footer') }}
