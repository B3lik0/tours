@php
    $title = __("site.legal.{$page}.title");
    $description = __("site.legal.{$page}.text");
@endphp

<x-layouts.app :title="$title" :description="$description">
    <article class="max-w-3xl space-y-4">
        <h1 class="text-3xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
        <p class="text-base leading-7 text-slate-700">{{ $description }}</p>
        <p class="text-sm text-slate-500">
            {{ __('site.legal.last_updated', ['date' => now()->locale(app()->getLocale())->isoFormat('D MMMM YYYY')]) }}
        </p>
    </article>
</x-layouts.app>
