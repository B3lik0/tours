@php($font = '-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif')

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:0 0 24px;">
    <tr>
        <td style="font-family:{{ $font }};">
            <p style="margin:0 0 8px;font-size:14px;font-weight:bold;line-height:1.5;color:#0f172a;">{{ __('checkout.calendar.title') }}</p>

            @foreach ($calendar['google'] as $link)
                <p style="margin:0 0 6px;font-size:14px;line-height:1.5;color:#334155;">
                    <a href="{{ $link['url'] }}" style="font-weight:bold;color:#0f766e;text-decoration:underline;">{{ $link['label'] }}</a>
                </p>
            @endforeach

            <p style="margin:0;font-size:14px;line-height:1.5;color:#334155;">
                <a href="{{ $calendar['ics_url'] }}" style="font-weight:bold;color:#0f766e;text-decoration:underline;">{{ __('checkout.calendar.ics') }}</a>
            </p>
        </td>
    </tr>
</table>
