@php
    $tones = [
        'amber' => ['background' => '#fef3c7', 'text' => '#78350f'],
        'green' => ['background' => '#d1fae5', 'text' => '#065f46'],
        'slate' => ['background' => '#e2e8f0', 'text' => '#1e293b'],
        'red' => ['background' => '#fee2e2', 'text' => '#991b1b'],
    ];

    $tone = $tones[$ticket->statusTone] ?? $tones['slate'];
    $font = '-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif';
    $mono = 'Courier New,Courier,monospace';
    $multipleGroups = count($ticket->groups) > 1;
@endphp

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#ffffff" style="width:100%;max-width:600px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:16px;border-collapse:separate;border-spacing:0;">
    <tr>
        <td colspan="3" style="padding:20px 24px 16px;border-bottom:1px solid #e2e8f0;font-family:{{ $font }};">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                    <td style="font-family:{{ $font }};font-size:12px;font-weight:bold;line-height:1.4;letter-spacing:0.12em;text-transform:uppercase;color:#0f766e;">
                        {{ $ticket->brand }}
                    </td>
                    <td align="right">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="right">
                            <tr>
                                <td bgcolor="{{ $tone['background'] }}" style="background-color:{{ $tone['background'] }};border-radius:999px;padding:5px 12px;font-family:{{ $font }};font-size:12px;font-weight:bold;line-height:1.2;color:{{ $tone['text'] }};">
                                    {{ $ticket->statusLabel }}
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    @foreach ($ticket->groups as $group)
        <tr>
            <td colspan="3" style="padding:20px 24px;font-family:{{ $font }};">
                @if (! $loop->first)
                    <hr style="border:0;border-top:1px solid #e2e8f0;margin:0 0 16px;">
                @endif
                <h2 style="margin:0 0 8px;font-size:20px;line-height:1.3;color:#0f172a;">{{ $group['tour_name'] }}</h2>
                <p style="margin:0 0 4px;font-size:14px;line-height:1.5;color:#334155;">
                    <time datetime="{{ $group['starts_at'] }}">{{ $group['date'] }}</time>
                </p>
                <p style="margin:0;font-size:24px;line-height:1.2;font-weight:bold;color:#0f172a;">
                    {{ $group['time'] }}
                    <span style="font-size:12px;font-weight:normal;color:#64748b;">{{ $group['timezone'] }}</span>
                </p>
                @if ($group['meeting_point'] !== null)
                    <p style="margin:8px 0 0;font-size:14px;line-height:1.5;color:#334155;">
                        <strong style="color:#0f172a;">{{ __('checkout.ticket.meeting_point') }}:</strong>
                        {{ $group['meeting_point'] }}
                    </p>
                @endif
            </td>
        </tr>
    @endforeach

    <tr>
        <td width="14" height="16" style="width:14px;height:16px;background-color:#f1f5f9;border-radius:0 999px 999px 0;font-size:0;line-height:0;">&nbsp;</td>
        <td style="padding:0;font-size:0;line-height:0;">
            <div style="border-top:1px dashed #cbd5e1;height:1px;font-size:0;line-height:0;">&nbsp;</div>
        </td>
        <td width="14" height="16" style="width:14px;height:16px;background-color:#f1f5f9;border-radius:999px 0 0 999px;font-size:0;line-height:0;">&nbsp;</td>
    </tr>

    <tr>
        <td colspan="3" style="padding:16px 24px 0;font-family:{{ $font }};">
            <p style="margin:0 0 8px;font-size:12px;font-weight:bold;letter-spacing:0.12em;text-transform:uppercase;color:#64748b;">{{ __('checkout.ticket.participants') }}</p>

            @foreach ($ticket->groups as $group)
                @if ($multipleGroups)
                    <p style="margin:{{ $loop->first ? '0' : '12px' }} 0 4px;font-size:12px;font-weight:bold;color:#475569;">{{ $group['date'] }} · {{ $group['time'] }}</p>
                @endif

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    @foreach ($group['participants'] as $participant)
                        <tr>
                            <td style="padding:3px 0;font-family:{{ $font }};font-size:14px;line-height:1.5;color:#334155;">{{ $participant['name'] }} × {{ $participant['quantity'] }}</td>
                            <td align="right" style="padding:3px 0;font-family:{{ $font }};font-size:14px;line-height:1.5;color:#0f172a;white-space:nowrap;">{{ \App\Services\Currency::format($participant['subtotal'], $ticket->currency) }}</td>
                        </tr>
                    @endforeach
                </table>
            @endforeach

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:12px;border-top:1px solid #e2e8f0;">
                <tr>
                    <td style="padding:12px 0 0;font-family:{{ $font }};font-size:16px;font-weight:bold;line-height:1.4;color:#0f172a;">{{ __('checkout.ticket.total') }}</td>
                    <td align="right" style="padding:12px 0 0;font-family:{{ $font }};font-size:20px;font-weight:bold;line-height:1.4;color:#0f172a;white-space:nowrap;">{{ \App\Services\Currency::format($ticket->total, $ticket->currency) }}</td>
                </tr>
            </table>

            <p style="margin:8px 0 0;font-size:12px;line-height:1.5;color:#64748b;">{{ __('checkout.currency_note', ['currency' => $ticket->currency]) }}</p>
            <p style="margin:4px 0 0;font-size:12px;line-height:1.5;color:#64748b;">{{ __('checkout.currency_refund_note', ['currency' => $ticket->currency]) }}</p>
        </td>
    </tr>

    <tr>
        <td colspan="3" bgcolor="#f8fafc" style="padding:20px 24px;background-color:#f8fafc;border-top:1px solid #e2e8f0;border-radius:0 0 14px 14px;font-family:{{ $font }};">
            <p style="margin:0;font-size:12px;font-weight:bold;letter-spacing:0.12em;text-transform:uppercase;color:#64748b;">{{ __('checkout.ticket.booking_code') }}</p>
            <p style="margin:6px 0 0;font-family:{{ $mono }};font-size:24px;font-weight:bold;letter-spacing:3px;line-height:1.3;color:#0f172a;">{{ $ticket->bookingCode }}</p>
            <p style="margin:12px 0 0;font-size:12px;font-weight:bold;letter-spacing:0.12em;text-transform:uppercase;color:#64748b;">{{ __('checkout.ticket.contact') }}</p>
            <p style="margin:4px 0 0;font-size:13px;line-height:1.5;color:#334155;">
                {{ $ticket->contactName }}<br>
                {{ $ticket->contactEmail }}
            </p>
        </td>
    </tr>
</table>
