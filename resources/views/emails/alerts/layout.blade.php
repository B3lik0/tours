<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" style="background-color:#f1f5f9;">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>@yield('title')</title>
</head>
<body style="margin:0;padding:0;width:100%;background-color:#f1f5f9;">
    <div style="display:none;max-height:0;max-width:0;overflow:hidden;opacity:0;color:#f1f5f9;font-size:1px;line-height:1px;">@yield('preheader')</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f1f5f9" style="width:100%;background-color:#f1f5f9;">
        <tr>
            <td align="center" style="padding:32px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;">
                    <tr>
                        <td style="padding:0 0 16px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12px;font-weight:bold;line-height:1.4;letter-spacing:0.12em;text-transform:uppercase;color:#0f766e;">
                            {{ config('app.name') }} · {{ __('mail.alerts.kicker') }}
                        </td>
                    </tr>
                    <tr>
                        <td style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:16px;line-height:1.6;color:#0f172a;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px 0 0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12px;line-height:1.5;color:#475569;">
                            <hr style="border:0;border-top:1px solid #cbd5e1;margin:0 0 16px;">
                            @yield('footer')
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
