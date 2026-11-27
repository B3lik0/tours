@extends('emails.orders.layout')

@section('title', __('mail.internal_new_booking.title'))
@section('preheader', __('mail.internal_new_booking.preheader', ['code' => $order->booking_code]))

@section('content')
    <h1 style="margin:0 0 16px;font-size:26px;line-height:1.25;">{{ __('mail.internal_new_booking.title') }}</h1>

    <p style="margin:0 0 24px;">{{ __('mail.internal_new_booking.intro') }}</p>

    <p style="margin:0 0 4px;"><strong>{{ __('mail.common.booking_code') }}:</strong> <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:18px;font-weight:bold;">{{ $order->booking_code }}</span></p>
    <p style="margin:0 0 24px;"><strong>{{ __('mail.common.paid_total') }}:</strong> {{ \App\Services\Currency::format($order->total, $order->moneda_codigo) }}</p>

    <section style="margin:0 0 24px;">
        <h2 style="margin:0 0 8px;font-size:20px;">{{ __('mail.internal_new_booking.contact') }}</h2>
        <ul style="margin:0;padding-left:20px;">
            <li>{{ __('mail.internal_new_booking.name') }}: {{ $order->contact_name }}</li>
            <li>{{ __('mail.internal_new_booking.email') }}: {{ $order->contact_email }}</li>
            @if ($order->contact_phone !== null)
                <li>{{ __('mail.internal_new_booking.phone') }}: {{ $order->contact_phone }}</li>
            @endif
        </ul>
    </section>

    <section style="margin:0 0 24px;">
        <h2 style="margin:0 0 8px;font-size:20px;">{{ __('mail.internal_new_booking.tours') }}</h2>
        @foreach ($order->items as $item)
            @php($tour = $item->departure->tour)
            <div style="margin:0 0 16px;padding:12px;border:1px solid #cbd5e1;border-radius:8px;">
                <p style="margin:0 0 4px;font-weight:bold;">{{ \App\Services\TourContent::field($tour, 'name', $order->locale) ?? $tour->slug }}</p>
                <p style="margin:0 0 8px;color:#334155;">
                    {{ __('mail.common.date_time', [
                        'date' => \App\Services\Format::date($item->departure->starts_at, $tour->timezone),
                        'time' => \App\Services\Format::time($item->departure->starts_at, $tour->timezone),
                    ]) }}
                </p>
                <ul style="margin:0;padding-left:20px;">
                    @foreach ($item->lines as $line)
                        <li>{{ __('mail.common.participant_line', ['name' => \App\Services\TourContent::categoryName($line->category, $order->locale) ?: $line->name, 'quantity' => $line->quantity]) }}</li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </section>

    <p style="margin:0 0 4px;">{{ __('mail.internal_new_booking.admin_note') }}</p>
    <p style="margin:0 0 24px;word-break:break-all;">
        <a href="{{ $adminUrl }}" style="color:#0f766e;font-weight:bold;">{{ __('mail.internal_new_booking.admin_link') }}</a><br>
        <span style="font-size:12px;color:#475569;">{{ $adminUrl }}</span>
    </p>
@endsection

@section('footer', __('mail.internal_new_booking.footer'))
