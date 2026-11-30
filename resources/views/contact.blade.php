@php
    $settings = app(\App\Services\Content\SiteSettings::class);
    $email = (string) $settings->get('contact_email');
    $phone = (string) $settings->get('contact_phone');
    $whatsapp = (string) $settings->get('whatsapp_number');
    $whatsappUrl = $settings->whatsappUrl();
    $title = $pageContent['title'] ?? __('site.contact.title');
    $description = $pageContent['description'] ?? __('site.contact.intro');
@endphp

<x-layouts.app :title="$title" :description="$description">
    <div class="max-w-2xl space-y-6">
        <h1 class="text-3xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>

        @if ($pageContent)
            <div class="space-y-4 text-base leading-7 text-slate-700 [&_blockquote]:border-l-4 [&_blockquote]:border-teal-700 [&_blockquote]:pl-4 [&_h2]:mt-6 [&_h2]:text-2xl [&_h2]:font-semibold [&_h2]:text-slate-900 [&_h3]:mt-5 [&_h3]:text-xl [&_h3]:font-semibold [&_h3]:text-slate-900 [&_h4]:mt-4 [&_h4]:text-lg [&_h4]:font-semibold [&_h4]:text-slate-900 [&_li]:ml-5 [&_ol]:list-decimal [&_ol]:space-y-1 [&_p]:leading-7 [&_ul]:list-disc [&_ul]:space-y-1">
                {!! $pageContent['body'] !!}
            </div>
        @else
            <p class="text-lg text-slate-600">{{ __('site.contact.intro') }}</p>
        @endif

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

            @if ($phone)
                <div>
                    <dt class="text-sm font-medium text-slate-500">{{ __('site.contact.phone') }}</dt>
                    <dd class="mt-1 text-base text-slate-900">
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="rounded font-medium text-teal-800 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">{{ $phone }}</a>
                    </dd>
                </div>
            @endif

            <div>
                <dt class="text-sm font-medium text-slate-500">{{ __('site.contact.whatsapp') }}</dt>
                <dd class="mt-1 text-base text-slate-900">
                    @if ($whatsappUrl)
                        <a href="{{ $whatsappUrl }}" class="rounded font-medium text-teal-800 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700" rel="noopener noreferrer">
                            {{ $whatsapp }}
                        </a>
                    @elseif ($whatsapp)
                        <span>{{ $whatsapp }}</span>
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
            @if ($whatsappUrl)
                <a href="{{ $whatsappUrl }}" rel="noopener noreferrer" class="inline-flex items-center rounded-md border border-teal-700 px-4 py-2 text-sm font-semibold text-teal-800 hover:bg-teal-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                    {{ __('site.contact.whatsapp_action') }}
                </a>
            @endif
        </div>
    </div>
</x-layouts.app>
