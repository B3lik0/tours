@extends('emails.orders.layout')

@section('title', __('mail.order_confirmation.title'))
@section('preheader', __('mail.order_confirmation.preheader', ['code' => $order->booking_code]))

@section('content')
    @php($font = '-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif')
    @php($invoiceUrl = route('booking.invoice', ['locale' => app()->getLocale(), 'token' => $order->public_token]))

    <h1 style="margin:0 0 8px;font-size:26px;line-height:1.25;color:#0f172a;">{{ __('mail.order_confirmation.title') }}</h1>

    <p style="margin:0 0 4px;">{{ __('mail.order_confirmation.greeting', ['name' => $order->contact_name]) }}</p>
    <p style="margin:0 0 24px;">{{ __('mail.order_confirmation.intro') }}</p>

    @include('emails.orders.ticket', ['ticket' => $ticket])

    <p style="margin:24px 0 12px;">{{ __('mail.order_confirmation.link_hint') }}</p>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
        <tr>
            <td align="center" bgcolor="#0f766e" style="background-color:#0f766e;border-radius:8px;">
                <a href="{{ $confirmationUrl }}" style="display:inline-block;padding:14px 28px;border-radius:8px;font-family:{{ $font }};font-size:16px;font-weight:bold;line-height:1.2;color:#ffffff;text-decoration:none;">{{ __('mail.order_confirmation.view_booking') }}</a>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 24px;">{{ __('mail.order_confirmation.voucher_attached') }}</p>

    <p style="margin:0 0 24px;">{{ __('mail.order_confirmation.invoice_hint') }} <a href="{{ $invoiceUrl }}" style="color:#0f766e;font-weight:bold;">{{ __('mail.order_confirmation.invoice_link') }}</a></p>

    @if ($ticket->calendar !== null)
        @include('emails.orders.calendar', ['calendar' => $ticket->calendar])
    @endif

    @foreach ($ticket->groups as $group)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f0fdfa" style="width:100%;margin:0 0 16px;background-color:#f0fdfa;border-left:4px solid #0f766e;">
            <tr>
                <td style="padding:12px 16px;font-family:{{ $font }};font-size:14px;line-height:1.5;color:#134e4a;">
                    <strong>{{ $group['tour_name'] }}:</strong>
                    {{ __('mail.order_confirmation.cancellation_policy', ['hours' => $group['cancellation_hours']]) }}
                    @if ($group['arrival_instructions'] !== null)
                        <span style="display:block;margin-top:4px;">{{ __('mail.order_confirmation.arrival') }}: {{ $group['arrival_instructions'] }}</span>
                    @endif
                </td>
            </tr>
        </table>
    @endforeach

    @if ($ticket->warningGroups !== [])
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#fffbeb" style="width:100%;margin:0 0 24px;background-color:#fffbeb;border:1px solid #fcd34d;border-radius:8px;">
            <tr>
                <td style="padding:16px 20px;font-family:{{ $font }};font-size:14px;line-height:1.5;color:#78350f;">
                    <h2 style="margin:0 0 8px;font-size:16px;line-height:1.3;color:#78350f;">{{ __('mail.order_confirmation.warnings') }}</h2>

                    @foreach ($ticket->warningGroups as $group)
                        <p style="margin:{{ $loop->first ? '0' : '12px' }} 0 4px;font-weight:bold;">{{ $group['tour_name'] }}</p>
                        <ul style="margin:0;padding-left:18px;">
                            @foreach ($group['warnings'] as $warning)
                                <li style="margin:0 0 4px;">
                                    {{ $warning['text'] }}
                                    @if ($warning['amount'] !== null)
                                        <span style="display:block;font-weight:bold;">{{ __('mail.order_confirmation.warning_amount', ['amount' => \App\Services\Currency::format($warning['amount'], (string) ($warning['currency'] ?? $ticket->currency))]) }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endforeach
                </td>
            </tr>
        </table>
    @endif

    <p style="margin:0 0 24px;font-size:12px;line-height:1.5;color:#475569;">{{ __('mail.common.price_note') }}</p>

    <p style="margin:0;">{{ __('mail.order_confirmation.closing') }}</p>
@endsection

@section('footer', __('mail.order_confirmation.footer', ['app' => config('app.name')]))
