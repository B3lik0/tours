{{ __('mail.invoice_request.title') }}

{{ __('mail.invoice_request.intro') }}

{{ __('mail.invoice_request.booking_code') }}: {{ $order->booking_code }}
{{ __('mail.invoice_request.total_paid') }}: {{ \App\Services\Currency::format($order->total, $order->moneda_codigo) }}

{{ __('mail.invoice_request.booking_dates') }}:
@foreach ($ticket->groups as $group)
{{ $group['tour_name'] }}
{{ __('mail.common.date_time', ['date' => $group['date'], 'time' => $group['time']]) }} ({{ $group['timezone'] }})
@endforeach

{{ __('mail.invoice_request.contact') }}:
- {{ __('mail.invoice_request.name') }}: {{ $order->contact_name }}
- {{ __('mail.invoice_request.email') }}: {{ $order->contact_email }}

{{ __('mail.invoice_request.fiscal') }}:
- {{ __('mail.invoice_request.legal_name') }}: {{ $data->legalName }}
- {{ __('mail.invoice_request.rfc') }}: {{ $data->rfc }}
- {{ __('mail.invoice_request.tax_regime') }}: {{ $data->taxRegimeCode }} — {{ $taxRegimeName }}
- {{ __('mail.invoice_request.postal_code') }}: {{ $data->postalCode }}
- {{ __('mail.invoice_request.cfdi_use') }}: {{ $data->cfdiUseCode }} — {{ $cfdiUseName }}
- {{ __('mail.invoice_request.invoice_email') }}: {{ $data->email }}

{{ __('mail.invoice_request.reply_hint') }}

--
{{ __('mail.invoice_request.footer') }}
