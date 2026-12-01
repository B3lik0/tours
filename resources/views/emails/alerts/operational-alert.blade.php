@extends('emails.alerts.layout')

@section('title', $title)
@section('preheader', __('mail.alerts.preheader', ['code' => $code]))

@section('content')
    <h1 style="margin:0 0 16px;font-size:26px;line-height:1.25;">{{ $title }}</h1>

    <p style="margin:0 0 16px;">{{ __('mail.alerts.intro') }}</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
        <tr>
            <td style="padding:4px 12px 4px 0;font-weight:bold;vertical-align:top;">{{ __('mail.alerts.code') }}</td>
            <td style="padding:4px 0;"><span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;">{{ $code }}</span></td>
        </tr>
        <tr>
            <td style="padding:4px 12px 4px 0;font-weight:bold;vertical-align:top;">{{ __('mail.alerts.severity') }}</td>
            <td style="padding:4px 0;">{{ __('admin.alerts.severities.'.$severity) }}</td>
        </tr>
        <tr>
            <td style="padding:4px 12px 4px 0;font-weight:bold;vertical-align:top;">{{ __('mail.alerts.time') }}</td>
            <td style="padding:4px 0;">{{ $occurredAt->copy()->setTimezone(config('app.timezone'))->format('Y-m-d H:i') }}</td>
        </tr>
    </table>

    <h2 style="margin:0 0 8px;font-size:20px;">{{ __('mail.alerts.context') }}</h2>

    @if ($context === [])
        <p style="margin:0 0 24px;">{{ __('mail.alerts.no_context') }}</p>
    @else
        <ul style="margin:0 0 24px;padding-left:20px;">
            @foreach ($context as $key => $value)
                <li>
                    <strong>{{ $key }}:</strong>
                    @if (is_array($value))
                        <span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:14px;">{{ json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</span>
                    @else
                        {{ $value }}
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    <p style="margin:0 0 4px;">{{ __('mail.alerts.link_hint') }}</p>
    <p style="margin:0 0 24px;word-break:break-all;">
        <a href="{{ $adminUrl }}" style="color:#0f766e;font-weight:bold;">{{ __('mail.alerts.link') }}</a><br>
        <span style="font-size:12px;color:#475569;">{{ $adminUrl }}</span>
    </p>
@endsection

@section('footer', __('mail.alerts.footer'))
