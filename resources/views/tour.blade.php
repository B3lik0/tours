@php
    $tourName = $content['name'] ?? $tour->slug;
    $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700';
@endphp

<x-layouts.app :title="$tourName" :description="$content['summary']">
    <x-seo.json-ld :data="$jsonLd ?? []" />
    <div class="grid gap-10 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div class="space-y-10">
        <div>
            <a href="{{ route('home', ['locale' => $locale]) }}" class="rounded text-sm font-medium text-teal-800 hover:underline {{ $focus }}">
                &larr; {{ __('tour.back') }}
            </a>
        </div>

        @if ($tour->media->isNotEmpty())
            <section aria-labelledby="gallery-heading">
                <h2 id="gallery-heading" class="sr-only">{{ __('tour.gallery') }}</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($tour->media->sortBy('position') as $media)
                        <img
                            src="{{ $media->url }}"
                            alt="{{ \App\Services\TourContent::mediaAlt($media, $locale, $tourName) }}"
                            class="w-full rounded-xl border border-slate-200 object-cover {{ $loop->first ? 'sm:col-span-2 sm:max-h-[28rem]' : 'max-h-72' }}"
                            loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                        >
                    @endforeach
                </div>
            </section>
        @endif

        <header class="max-w-3xl space-y-4">
            @if ($tour->is_featured)
                <p class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900">{{ __('tour.featured') }}</p>
            @endif

            <h1 class="text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl">{{ $tourName }}</h1>

            @if ($content['summary'])
                <p class="text-lg leading-8 text-slate-600">{{ $content['summary'] }}</p>
            @endif

            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="font-medium text-slate-500">{{ __('tour.duration') }}</dt>
                    <dd class="mt-0.5 text-slate-900">{{ \App\Services\Format::duration($tour->duration_minutes) }}</dd>
                </div>

                @if ($tour->idiomas->isNotEmpty())
                    <div>
                        <dt class="font-medium text-slate-500">{{ __('tour.languages') }}</dt>
                        <dd class="mt-0.5 text-slate-900">{{ $tour->idiomas->pluck('nombre')->join(', ') }}</dd>
                    </div>
                @endif

                @if ($content['location'])
                    <div>
                        <dt class="font-medium text-slate-500">{{ __('tour.location') }}</dt>
                        <dd class="mt-0.5 text-slate-900">{{ $content['location'] }}</dd>
                    </div>
                @endif
            </dl>

            @if ($fromPrice !== null)
                <p class="text-xl font-semibold text-slate-900">
                    {{ __('tour.from', ['price' => \App\Services\Currency::format($fromPrice, $currency)]) }}
                </p>
                <p class="text-sm text-slate-600">{{ __('tour.price_includes_taxes') }}</p>
            @endif
        </header>

        @if ($tour->warnings->isNotEmpty())
            <section aria-labelledby="warnings-heading" class="rounded-xl border border-amber-300 bg-amber-50 p-5">
                <h2 id="warnings-heading" class="text-base font-semibold text-amber-900">{{ __('tour.warnings') }}</h2>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-amber-950">
                    @foreach ($tour->warnings as $warning)
                        @php($warningText = \App\Services\TourContent::warningText($warning, $locale))
                        @if ($warningText)
                            <li>
                                {{ $warningText }}
                                @if ($warning->amount !== null)
                                    <span class="block">{{ __('tour.warning_amount', ['amount' => \App\Services\Currency::format($warning->amount, $warning->moneda_codigo ?? $currency)]) }}</span>
                                @endif
                            </li>
                        @endif
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($content['description'])
            <section aria-labelledby="about-heading" class="max-w-3xl space-y-3">
                <h2 id="about-heading" class="text-2xl font-semibold tracking-tight text-slate-900">{{ __('tour.about') }}</h2>
                <p class="whitespace-pre-line text-base leading-7 text-slate-700">{{ $content['description'] }}</p>
            </section>
        @endif

        @if ($content['includes'] || $content['excludes'])
            <div class="grid max-w-3xl gap-6 sm:grid-cols-2">
                @if ($content['includes'])
                    <section aria-labelledby="includes-heading" class="rounded-xl border border-slate-200 bg-white p-5">
                        <h2 id="includes-heading" class="text-lg font-semibold text-slate-900">{{ __('tour.includes') }}</h2>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $content['includes'] }}</p>
                    </section>
                @endif

                @if ($content['excludes'])
                    <section aria-labelledby="excludes-heading" class="rounded-xl border border-slate-200 bg-white p-5">
                        <h2 id="excludes-heading" class="text-lg font-semibold text-slate-900">{{ __('tour.excludes') }}</h2>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $content['excludes'] }}</p>
                    </section>
                @endif
            </div>
        @endif

        <div class="grid max-w-4xl gap-6 sm:grid-cols-2">
            @if ($content['meeting_point'])
                <section aria-labelledby="meeting-heading" class="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 id="meeting-heading" class="text-lg font-semibold text-slate-900">{{ __('tour.meeting_point') }}</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $content['meeting_point'] }}</p>
                </section>
            @endif

            @if ($content['arrival_instructions'])
                <section aria-labelledby="arrival-heading" class="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 id="arrival-heading" class="text-lg font-semibold text-slate-900">{{ __('tour.arrival') }}</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $content['arrival_instructions'] }}</p>
                </section>
            @endif
        </div>

        <section aria-labelledby="cancellation-heading" class="max-w-3xl space-y-2">
            <h2 id="cancellation-heading" class="text-2xl font-semibold tracking-tight text-slate-900">{{ __('tour.cancellation') }}</h2>
            <p class="text-base leading-7 text-slate-700">
                {{ __('tour.cancellation_policy', ['hours' => $tour->cancellation_hours]) }}
            </p>
        </section>
        </div>

        <aside class="lg:sticky lg:top-6 lg:self-start">
            <livewire:booking-widget :tour="$tour" />
        </aside>
    </div>
</x-layouts.app>
