@php
    $email = $contact['email'] ?? '';
    $whatsapp = $contact['whatsapp'] ?? '';
    $whatsappDigits = preg_replace('/\D+/', '', $whatsapp);
@endphp

<x-layouts.app :title="__('site.contact.title')" :description="__('site.contact.intro')">
    <div class="max-w-2xl space-y-6">
        <h1 class="text-3xl font-semibold tracking-tight text-slate-900">{{ __('site.contact.title') }}</h1>
        <p class="text-lg text-slate-600">{{ __('site.contact.intro') }}</p>

        <dl class="grid gap-4 rounded-lg border border-slate-200 bg-white p-6 sm:grid-cols-2">
            <div>
                <dt class="text-sm font-medium text-slate-500">{{ __('site.contact.email') }}</dt>
                <dd class="mt-1 text-base text-slate-900">
                    @if ($email)
                        <a href="mailto:{{ $email }}" class="rounded font-medium text-teal-800 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">{{ $email }}</a>
                    @else
                        <span class="text-slate-500">{{ __('site.contact.not_configured') }}</span>
                    @endif
                </dd>
            </div>

            <div>
                <dt class="text-sm font-medium text-slate-500">{{ __('site.contact.whatsapp') }}</dt>
                <dd class="mt-1 text-base text-slate-900">
                    @if ($whatsapp)
                        <a href="https://wa.me/{{ $whatsappDigits }}" class="rounded font-medium text-teal-800 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700" rel="noopener">
                            {{ $whatsapp }}
                        </a>
                    @else
                        <span class="text-slate-500">{{ __('site.contact.not_configured') }}</span>
                    @endif
                </dd>
            </div>
        </dl>

        <div class="flex flex-wrap gap-3">
            @if ($email)
                <a href="mailto:{{ $email }}" class="inline-flex items-center rounded-md bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                    {{ __('site.contact.email_action') }}
                </a>
            @endif
            @if ($whatsapp)
                <a href="https://wa.me/{{ $whatsappDigits }}" rel="noopener" class="inline-flex items-center rounded-md border border-teal-700 px-4 py-2 text-sm font-semibold text-teal-800 hover:bg-teal-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                    {{ __('site.contact.whatsapp_action') }}
                </a>
            @endif
        </div>
    </div>
</x-layouts.app>
