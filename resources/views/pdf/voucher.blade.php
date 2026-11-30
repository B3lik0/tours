<!DOCTYPE html>
<html lang="{{ $ticket->locale }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('checkout.voucher.document_title') }} · {{ $ticket->bookingCode }}</title>
    <style>
        /* dompdf: no flex/grid, so the layout is built with tables and fixed widths. */
        @page { margin: 0; }
        html, body { margin: 0; padding: 0; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            line-height: 1.5;
            color: #0f172a;
        }
        p { margin: 0; }
        h2 { margin: 0; }

        .band { background: #0f766e; color: #ffffff; }
        .band td { padding: 26px 48px 24px; vertical-align: middle; }
        .brand {
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: #99f6e4;
        }
        .doc-title { margin-top: 4px; font-size: 24px; font-weight: bold; color: #ffffff; }
        .badge {
            background: #ffffff;
            color: #0f766e;
            border-radius: 12px;
            padding: 5px 14px;
            font-size: 10px;
            font-weight: bold;
        }

        .sheet { padding: 28px 48px 70px; }

        .code-box { width: 100%; background: #f0fdfa; border: 1px solid #5eead4; border-radius: 8px; }
        .code-box td { padding: 16px 22px; vertical-align: middle; }
        .code-label {
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #0f766e;
        }
        .code {
            margin-top: 4px;
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 30px;
            font-weight: bold;
            letter-spacing: 5px;
            color: #0f172a;
        }
        .code-hint { font-size: 10px; color: #475569; text-align: right; }

        .card { width: 100%; margin-top: 22px; border: 1px solid #cbd5e1; border-radius: 8px; }
        .card-head { background: #f1f5f9; border-bottom: 1px solid #cbd5e1; }
        .card-head td { padding: 12px 20px; }
        .tour-name { font-size: 16px; font-weight: bold; color: #0f172a; }
        .card td { vertical-align: top; }
        .when td { padding: 16px 20px 6px; }
        .label {
            font-size: 8.5px;
            font-weight: bold;
            letter-spacing: 1.6px;
            text-transform: uppercase;
            color: #64748b;
        }
        .when-value { margin-top: 3px; font-size: 17px; font-weight: bold; color: #0f172a; }
        .when-sub { font-size: 9.5px; color: #64748b; }
        .row td { padding: 10px 20px 4px; border-top: 1px solid #e2e8f0; }
        .row-value { margin-top: 3px; font-size: 11px; color: #0f172a; }
        .participants { margin: 4px 0 0; padding: 0; list-style: none; }
        .participants li { margin: 0 0 3px; font-size: 11px; }
        .qty { font-weight: bold; color: #0f766e; }
        .policy {
            margin: 6px 20px 16px;
            padding: 9px 12px;
            background: #f0fdfa;
            border-left: 3px solid #0f766e;
            font-size: 10px;
            color: #134e4a;
        }

        .warnings {
            margin-top: 22px;
            padding: 14px 20px 12px;
            background: #fffbeb;
            border: 1px solid #fcd34d;
            border-radius: 8px;
        }
        .warnings-title {
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1.8px;
            text-transform: uppercase;
            color: #92400e;
        }
        .warning-tour { margin-top: 8px; font-size: 11px; font-weight: bold; color: #78350f; }
        .warnings ul { margin: 4px 0 0 16px; padding: 0; }
        .warnings li { margin: 0 0 3px; font-size: 10.5px; color: #78350f; }
        .warning-amount { display: block; font-weight: bold; }

        .info { width: 100%; margin-top: 22px; }
        .info td { vertical-align: top; padding: 0; }
        .info-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 16px; }
        .info-value { margin-top: 3px; font-size: 11px; color: #0f172a; }
        .note { font-size: 10px; color: #334155; }

        .footer {
            position: fixed;
            left: 48px;
            right: 48px;
            bottom: 26px;
            padding-top: 8px;
            border-top: 1px solid #cbd5e1;
        }
        .url-label { font-size: 8.5px; color: #64748b; }
        .url { font-family: 'DejaVu Sans Mono', monospace; font-size: 8px; color: #0f766e; word-wrap: break-word; }
    </style>
</head>
<body>
    <table class="band" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td>
                <p class="brand">{{ $ticket->brand }}</p>
                <p class="doc-title">{{ __('checkout.voucher.document_title') }}</p>
            </td>
            <td align="right" width="150">
                <span class="badge">{{ $ticket->statusLabel }}</span>
            </td>
        </tr>
    </table>

    <div class="sheet">
        <table class="code-box" cellpadding="0" cellspacing="0" border="0">
            <tr>
                <td>
                    <p class="code-label">{{ __('checkout.ticket.booking_code') }}</p>
                    <p class="code">{{ $ticket->bookingCode }}</p>
                </td>
                <td width="230">
                    <p class="code-hint">{{ __('checkout.voucher.show_note') }}</p>
                </td>
            </tr>
        </table>

        @foreach ($ticket->groups as $group)
            <table class="card" cellpadding="0" cellspacing="0" border="0">
                <tr class="card-head">
                    <td colspan="2"><h2 class="tour-name">{{ $group['tour_name'] }}</h2></td>
                </tr>
                <tr class="when">
                    <td width="55%">
                        <p class="label">{{ __('checkout.ticket.date') }}</p>
                        <p class="when-value"><time datetime="{{ $group['starts_at'] }}">{{ $group['date'] }}</time></p>
                    </td>
                    <td>
                        <p class="label">{{ __('checkout.ticket.start_time') }}</p>
                        <p class="when-value">{{ $group['time'] }}</p>
                        <p class="when-sub">{{ $group['timezone'] }}</p>
                    </td>
                </tr>
                @if ($group['meeting_point'] !== null)
                    <tr class="row">
                        <td colspan="2">
                            <p class="label">{{ __('checkout.ticket.meeting_point') }}</p>
                            <p class="row-value">{!! nl2br(e($group['meeting_point'])) !!}</p>
                        </td>
                    </tr>
                @endif
                @if ($group['arrival_instructions'] !== null)
                    <tr class="row">
                        <td colspan="2">
                            <p class="label">{{ __('checkout.calendar.arrival') }}</p>
                            <p class="row-value">{!! nl2br(e($group['arrival_instructions'])) !!}</p>
                        </td>
                    </tr>
                @endif
                <tr class="row">
                    <td colspan="2">
                        <p class="label">{{ __('checkout.ticket.participants') }}</p>
                        <ul class="participants">
                            @foreach ($group['participants'] as $participant)
                                <li>
                                    {{ $participant['name'] }}
                                    <span class="qty">&times; {{ $participant['quantity'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="padding: 8px 0 0; border-top: 1px solid #e2e8f0;">
                        <p class="policy">{{ __('checkout.voucher.cancellation', ['hours' => $group['cancellation_hours']]) }}</p>
                    </td>
                </tr>
            </table>
        @endforeach

        @if ($ticket->warningGroups !== [])
            <div class="warnings">
                <p class="warnings-title">{{ __('checkout.warnings_title') }}</p>

                @foreach ($ticket->warningGroups as $group)
                    <p class="warning-tour">{{ $group['tour_name'] }}</p>
                    <ul>
                        @foreach ($group['warnings'] as $warning)
                            <li>
                                {!! nl2br(e($warning['text'])) !!}
                                @if ($warning['amount'] !== null)
                                    <span class="warning-amount">
                                        {{ __('checkout.warning_amount', ['amount' => \App\Services\Currency::format($warning['amount'], (string) ($warning['currency'] ?? $ticket->currency))]) }}
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        @endif

        <table class="info" cellpadding="0" cellspacing="0" border="0">
            <tr>
                <td>
                    <div class="info-box">
                        <p class="label">{{ __('checkout.ticket.contact') }}</p>
                        @if ($ticket->contactName !== '')
                            <p class="info-value"><strong>{{ $ticket->contactName }}</strong></p>
                        @endif
                        @if ($ticket->contactEmail !== '')
                            <p class="info-value">{{ $ticket->contactEmail }}</p>
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        <p class="url-label">{{ __('checkout.voucher.confirmation_url') }}</p>
        <p class="url">{{ $confirmationUrl }}</p>
    </div>
</body>
</html>
