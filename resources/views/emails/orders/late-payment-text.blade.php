{{ __('mail.late_payment.title') }}

{{ __('mail.late_payment.greeting', ['name' => $order->contact_name]) }}

{{ __('mail.late_payment.intro', ['code' => $order->booking_code]) }}

{{ __('mail.late_payment.refund', ['amount' => \App\Services\Currency::format($order->total, $order->moneda_codigo)]) }}

{{ __('mail.late_payment.refund_timing') }}

{{ __('mail.late_payment.contact') }}

{{ __('mail.late_payment.closing') }}

--
{{ __('mail.late_payment.footer', ['app' => config('app.name')]) }}
