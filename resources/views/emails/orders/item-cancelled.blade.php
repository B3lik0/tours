@extends('emails.orders.layout')

@section('title', __('mail.item_cancelled.title'))
@section('preheader', __('mail.item_cancelled.preheader', ['code' => $order->booking_code]))

@section('content')
    @php($font = '-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif')

    <h1 style="margin:0 0 8px;font-size:26px;line-height:1.25;color:#0f172a;">{{ __('mail.item_cancelled.title') }}</h1>

    <p style="margin:0 0 4px;">{{ __('mail.item_cancelled.greeting', ['name' => $order->contact_name]) }}</p>
    <p style="margin:0 0 24px;">{{ __('mail.item_cancelled.intro') }}</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f8fafc" style="width:100%;margin:0 0 24px;background-color:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;">
        <tr>
            <td style="padding:16px 20px;font-family:{{ $font }};font-size:15px;line-height:1.6;color:#0f172a;">
                <p style="margin:0 0 6px;"><strong>{{ __('mail.item_cancelled.tour') }}:</strong> {{ $tourName }}</p>
                <p style="margin:0 0 6px;">{{ __('mail.item_cancelled.date_time', ['date' => $date, 'time' => $time]) }} ({{ $timezone }})</p>
                <p style="margin:0;"><strong>{{ __('mail.common.booking_code') }}:</strong> {{ $order->booking_code }}</p>
            </td>
        </tr>
    </table>

    <h2 style="margin:0 0 8px;font-size:18px;line-height:1.3;color:#0f172a;">{{ __('mail.item_cancelled.refund_title') }}</h2>

    <p style="margin:0 0 8px;">
        @if ($refundStatus === 'none')
            {{ __('mail.item_cancelled.no_refund') }}
        @elseif ($refundStatus === 'completed')
            {{ __('mail.item_cancelled.refund_completed', ['amount' => $refundAmountFormatted]) }}
        @else
            {{ __('mail.item_cancelled.refund_processing', ['amount' => $refundAmountFormatted]) }}
        @endif
    </p>

    @if ($refundStatus !== 'none')
        <p style="margin:0 0 24px;font-size:14px;line-height:1.6;color:#475569;">{{ __('mail.item_cancelled.refund_timing') }}</p>
    @endif

    <p style="margin:0 0 12px;">{{ __('mail.item_cancelled.link_hint') }}</p>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
        <tr>
            <td align="center" bgcolor="#0f766e" style="background-color:#0f766e;border-radius:8px;">
                <a href="{{ $bookingUrl }}" style="display:inline-block;padding:14px 28px;border-radius:8px;font-family:{{ $font }};font-size:16px;font-weight:bold;line-height:1.2;color:#ffffff;text-decoration:none;">{{ __('mail.item_cancelled.view_booking') }}</a>
            </td>
        </tr>
    </table>

    <p style="margin:0;">{{ __('mail.item_cancelled.closing') }}</p>
@endsection

@section('footer', __('mail.item_cancelled.footer', ['app' => config('app.name')]))
