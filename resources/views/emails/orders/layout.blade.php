<!DOCTYPE html>
<html lang="{{ $order->locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;">
    <div style="display:none;font-size:1px;color:#f1f5f9;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;">@yield('preheader')</div>
    <main style="max-width:640px;margin:0 auto;padding:24px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.5;color:#0f172a;background-color:#ffffff;">
        <p style="margin:0 0 24px;font-size:14px;font-weight:bold;letter-spacing:0.08em;text-transform:uppercase;color:#0f766e;">{{ config('app.name') }}</p>
        @yield('content')
        <hr style="border:0;border-top:1px solid #e2e8f0;margin:32px 0 16px;">
        <p style="margin:0;font-size:12px;color:#475569;">@yield('footer')</p>
    </main>
</body>
</html>
