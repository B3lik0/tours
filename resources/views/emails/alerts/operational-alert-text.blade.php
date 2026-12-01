{{ $title }}

{{ __('mail.alerts.intro') }}

{{ __('mail.alerts.code') }}: {{ $code }}
{{ __('mail.alerts.severity') }}: {{ __('admin.alerts.severities.'.$severity) }}
{{ __('mail.alerts.time') }}: {{ $occurredAt->copy()->setTimezone(config('app.timezone'))->format('Y-m-d H:i') }}

{{ __('mail.alerts.context') }}:
@if ($context === [])
{{ __('mail.alerts.no_context') }}
@else
@foreach ($context as $key => $value)
- {{ $key }}: {{ is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $value }}
@endforeach
@endif

{{ __('mail.alerts.link_hint') }}
{{ $adminUrl }}

--
{{ __('mail.alerts.footer') }}
