@extends('emails.orders.layout')

@section('title', __('mail.late_payment.title'))
@section('preheader', __('mail.late_payment.preheader'))

@section('content')
    <h1 style="margin:0 0 16px;font-size:26px;line-height:1.25;">{{ __('mail.late_payment.title') }}</h1>

    <p style="margin:0 0 8px;">{{ __('mail.late_payment.greeting', ['name' => $order->contact_name]) }}</p>
    <p style="margin:0 0 16px;">{{ __('mail.late_payment.intro', ['code' => $order->booking_code]) }}</p>

    <p style="margin:0 0 8px;font-size:18px;"><strong>{{ __('mail.late_payment.refund', ['amount' => \App\Services\Currency::format($order->total, $order->moneda_codigo)]) }}</strong></p>
    <p style="margin:0 0 24px;">{{ __('mail.late_payment.refund_timing') }}</p>

    <p style="margin:0 0 8px;">{{ __('mail.late_payment.contact') }}</p>
    <p style="margin:0;">{{ __('mail.late_payment.closing') }}</p>
@endsection

@section('footer', __('mail.late_payment.footer', ['app' => config('app.name')]))
