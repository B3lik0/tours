@extends('emails.orders.layout')

@section('title', __('mail.internal_item_cancelled.title'))
@section('preheader', __('mail.internal_item_cancelled.preheader', ['code' => $order->booking_code]))

@section('content')
    @php($font = '-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif')

    <h1 style="margin:0 0 16px;font-size:26px;line-height:1.25;">{{ __('mail.internal_item_cancelled.title') }}</h1>

    <p style="margin:0 0 24px;">{{ __('mail.internal_item_cancelled.intro', ['code' => $order->booking_code]) }}</p>

    <p style="margin:0 0 4px;"><strong>{{ __('mail.common.booking_code') }}:</strong> <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:18px;font-weight:bold;">{{ $order->booking_code }}</span></p>
    <p style="margin:0 0 24px;"><strong>{{ __('mail.internal_item_cancelled.who') }}:</strong> {{ $byCustomer ? __('mail.internal_item_cancelled.customer') : __('mail.internal_item_cancelled.admin') }}</p>

    <section style="margin:0 0 24px;">
        <h2 style="margin:0 0 8px;font-size:20px;">{{ __('mail.internal_item_cancelled.contact') }}</h2>
        <ul style="margin:0;padding-left:20px;">
            <li>{{ __('mail.internal_item_cancelled.name') }}: {{ $order->contact_name }}</li>
            <li>{{ __('mail.internal_item_cancelled.email') }}: {{ $order->contact_email }}</li>
            @if ($order->contact_phone !== null)
                <li>{{ __('mail.internal_item_cancelled.phone') }}: {{ $order->contact_phone }}</li>
            @endif
        </ul>
    </section>

    <section style="margin:0 0 24px;">
        <h2 style="margin:0 0 8px;font-size:20px;">{{ __('mail.internal_item_cancelled.cancelled_item') }}</h2>
        <div style="margin:0 0 16px;padding:12px;border:1px solid #cbd5e1;border-radius:8px;">
            <p style="margin:0 0 4px;font-weight:bold;">{{ $tourName }}</p>
            <p style="margin:0;color:#334155;">{{ __('mail.item_cancelled.date_time', ['date' => $date, 'time' => $time]) }} ({{ $timezone }})</p>
        </div>
    </section>

    <section style="margin:0 0 24px;">
        <h2 style="margin:0 0 8px;font-size:20px;">{{ __('mail.internal_item_cancelled.refund') }}</h2>
        <p style="margin:0 0 4px;">{{ __('mail.internal_item_cancelled.refund_amount', ['amount' => $refundAmountFormatted]) }}</p>
        <p style="margin:0;">{{ __('mail.internal_item_cancelled.refund_status.'.$refundStatus) }}</p>
    </section>
@endsection

@section('footer', __('mail.internal_item_cancelled.footer'))
