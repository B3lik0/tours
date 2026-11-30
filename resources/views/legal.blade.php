@php
    $title = $pageContent['title'] ?? __("site.legal.{$page}.title");
    $description = $pageContent['description'] ?? __("site.legal.{$page}.text");
    $updatedAt = $pageContent
        ? \Illuminate\Support\Carbon::parse($pageContent['updated_at'])->locale(app()->getLocale())->isoFormat('D MMMM YYYY')
        : now()->locale(app()->getLocale())->isoFormat('D MMMM YYYY');
@endphp

<x-layouts.app :title="$title" :description="$description">
    <article class="max-w-3xl space-y-4">
        <h1 class="text-3xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>

        @if ($pageContent)
            <div class="space-y-4 text-base leading-7 text-slate-700 [&_blockquote]:border-l-4 [&_blockquote]:border-teal-700 [&_blockquote]:pl-4 [&_h2]:mt-6 [&_h2]:text-2xl [&_h2]:font-semibold [&_h2]:text-slate-900 [&_h3]:mt-5 [&_h3]:text-xl [&_h3]:font-semibold [&_h3]:text-slate-900 [&_h4]:mt-4 [&_h4]:text-lg [&_h4]:font-semibold [&_h4]:text-slate-900 [&_li]:ml-5 [&_ol]:list-decimal [&_ol]:space-y-1 [&_p]:leading-7 [&_ul]:list-disc [&_ul]:space-y-1">
                {!! $pageContent['body'] !!}
            </div>
        @else
            <p class="text-base leading-7 text-slate-700">{{ __("site.legal.{$page}.text") }}</p>
        @endif

        <p class="text-sm text-slate-500">
            {{ __('site.legal.last_updated', ['date' => $updatedAt]) }}
        </p>
    </article>
</x-layouts.app>
