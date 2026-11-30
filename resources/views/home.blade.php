@php
    $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700';
    $hero = app(\App\Services\Content\PageContent::class)->content('home-hero');
    $heroTitle = $hero['title'] ?? __('site.home.title');
    $heroDescription = $hero['description'] ?? __('site.home.subtitle');
@endphp

<x-layouts.app :title="$heroTitle" :description="$heroDescription">
    <x-seo.json-ld :data="$jsonLd" />
    <section class="mb-10 max-w-3xl space-y-3">
        <h1 class="text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl">{{ $heroTitle }}</h1>

        @if ($hero)
            <div class="space-y-3 text-lg text-slate-600 [&_a]:text-teal-800 [&_a]:underline [&_p]:leading-7">
                {!! $hero['body'] !!}
            </div>
        @else
            <p class="text-lg text-slate-600">{{ __('site.home.subtitle') }}</p>
        @endif
    </section>

    <section aria-labelledby="tours-heading">
        <h2 id="tours-heading" class="sr-only">{{ __('site.home.tours_heading') }}</h2>

        @if ($tours === [])
            <p class="rounded-lg border border-slate-200 bg-white p-6 text-slate-600">{{ __('site.home.no_tours') }}</p>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($tours as $tour)
                    <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <a href="{{ route('tour', ['locale' => $locale, 'slug' => $tour['slug']]) }}" class="group block rounded-xl {{ $focus }}">
                            @if ($tour['image'])
                                <img
                                    src="{{ $tour['image'] }}"
                                    alt="{{ $tour['image_alt'] }}"
                                    loading="lazy"
                                    class="aspect-[3/2] w-full object-cover transition duration-200 group-hover:opacity-95"
                                >
                            @else
                                <div class="aspect-[3/2] w-full bg-slate-100" aria-hidden="true"></div>
                            @endif

                            <div class="space-y-3 p-5">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <h3 class="text-lg font-semibold leading-6 text-slate-900 group-hover:text-teal-800">{{ $tour['name'] }}</h3>
                                    @if ($tour['is_featured'])
                                        <span class="inline-flex shrink-0 items-center rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-900">
                                            {{ __('site.home.recommended') }}
                                        </span>
                                    @endif
                                </div>

                                @if ($tour['summary'])
                                    <p class="text-sm leading-6 text-slate-600">{{ $tour['summary'] }}</p>
                                @endif

                                <p class="text-sm text-slate-500">{{ $tour['duration'] }}</p>

                                <p class="text-base font-semibold text-slate-900">
                                    @if ($tour['from_price'] !== null)
                                        {{ __('site.home.from', ['price' => \App\Services\Currency::format($tour['from_price'], $currency)]) }}
                                    @else
                                        {{ __('site.home.price_unavailable') }}
                                    @endif
                                </p>
                            </div>
                        </a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.app>
