@extends('emails.orders.layout')

@section('title', __('mail.invoice_request.title'))
@section('preheader', __('mail.invoice_request.preheader', ['code' => $order->booking_code]))

@section('content')
    <h1 style="margin:0 0 16px;font-size:26px;line-height:1.25;">{{ __('mail.invoice_request.title') }}</h1>

    <p style="margin:0 0 24px;">{{ __('mail.invoice_request.intro') }}</p>

    <p style="margin:0 0 4px;"><strong>{{ __('mail.invoice_request.booking_code') }}:</strong> <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:18px;font-weight:bold;">{{ $order->booking_code }}</span></p>
    <p style="margin:0 0 24px;"><strong>{{ __('mail.invoice_request.total_paid') }}:</strong> {{ \App\Services\Currency::format($order->total, $order->moneda_codigo) }}</p>

    <section style="margin:0 0 24px;">
        <h2 style="margin:0 0 8px;font-size:20px;">{{ __('mail.invoice_request.booking_dates') }}</h2>
        @foreach ($ticket->groups as $group)
            <p style="margin:0 0 6px;">
                <strong>{{ $group['tour_name'] }}</strong><br>
                {{ __('mail.common.date_time', ['date' => $group['date'], 'time' => $group['time']]) }} ({{ $group['timezone'] }})
            </p>
        @endforeach
    </section>

    <section style="margin:0 0 24px;">
        <h2 style="margin:0 0 8px;font-size:20px;">{{ __('mail.invoice_request.contact') }}</h2>
        <ul style="margin:0;padding-left:20px;">
            <li>{{ __('mail.invoice_request.name') }}: {{ $order->contact_name }}</li>
            <li>{{ __('mail.invoice_request.email') }}: {{ $order->contact_email }}</li>
        </ul>
    </section>

    <section style="margin:0 0 24px;">
        <h2 style="margin:0 0 8px;font-size:20px;">{{ __('mail.invoice_request.fiscal') }}</h2>
        <ul style="margin:0;padding-left:20px;">
            <li>{{ __('mail.invoice_request.legal_name') }}: {{ $data->legalName }}</li>
            <li>{{ __('mail.invoice_request.rfc') }}: {{ $data->rfc }}</li>
            <li>{{ __('mail.invoice_request.tax_regime') }}: {{ $data->taxRegimeCode }} — {{ $taxRegimeName }}</li>
            <li>{{ __('mail.invoice_request.postal_code') }}: {{ $data->postalCode }}</li>
            <li>{{ __('mail.invoice_request.cfdi_use') }}: {{ $data->cfdiUseCode }} — {{ $cfdiUseName }}</li>
            <li>{{ __('mail.invoice_request.invoice_email') }}: {{ $data->email }}</li>
        </ul>
    </section>

    <p style="margin:0;">{{ __('mail.invoice_request.reply_hint') }}</p>
@endsection

@section('footer', __('mail.invoice_request.footer'))
