@props(['calendar'])

@php($titleId = 'calendar-actions-'.\Illuminate\Support\Str::random(8))

<section
    {{ $attributes->merge(['class' => 'mt-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm shadow-slate-200/60 print:hidden']) }}
    aria-labelledby="{{ $titleId }}"
>
    <h2 id="{{ $titleId }}" class="text-sm font-semibold text-slate-900">{{ __('checkout.calendar.title') }}</h2>

    <div class="mt-3 flex flex-wrap gap-2">
        @foreach ($calendar['google'] as $link)
            <a
                href="{{ $link['url'] }}"
                target="_blank"
                rel="noopener noreferrer"
                aria-label="{{ $link['aria'] }}"
                class="inline-flex items-center rounded-full border border-teal-700 bg-white px-4 py-2 text-sm font-semibold text-teal-800 hover:bg-teal-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
            >{{ $link['label'] }}</a>
        @endforeach

        <a
            href="{{ $calendar['ics_url'] }}"
            aria-label="{{ __('checkout.calendar.ics_aria') }}"
            class="inline-flex items-center rounded-full border border-teal-700 bg-white px-4 py-2 text-sm font-semibold text-teal-800 hover:bg-teal-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
        >{{ __('checkout.calendar.ics') }}</a>
    </div>
</section>
