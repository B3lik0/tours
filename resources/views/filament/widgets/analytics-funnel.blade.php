<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-base font-semibold">{{ __('admin.analytics.heading') }}</h2>

            <label class="flex items-center gap-2 text-sm">
                <span>{{ __('admin.analytics.period') }}</span>
                <select
                    wire:model.live="period"
                    class="rounded-md border border-gray-300 bg-white px-2 py-1 text-sm text-gray-900 focus:border-teal-600 focus:outline-none dark:border-white/10 dark:bg-gray-900 dark:text-white"
                >
                    @foreach ($periods as $option)
                        <option value="{{ $option }}">{{ __('admin.analytics.days', ['days' => $option]) }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <dl class="mt-5 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
            <div>
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('admin.analytics.views') }}</dt>
                <dd class="text-2xl font-semibold" data-total="tour_view">{{ $totals[\App\Services\Analytics\Analytics::TOUR_VIEW] }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('admin.analytics.checkouts') }}</dt>
                <dd class="text-2xl font-semibold" data-total="checkout_start">{{ $totals[\App\Services\Analytics\Analytics::CHECKOUT_START] }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('admin.analytics.payments') }}</dt>
                <dd class="text-2xl font-semibold" data-total="payment_completed">{{ $totals[\App\Services\Analytics\Analytics::PAYMENT_COMPLETED] }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('admin.analytics.rate_checkout_view') }}</dt>
                <dd class="text-2xl font-semibold" data-rate="checkout_view">{{ $rates['checkout_view'] }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('admin.analytics.rate_payment_checkout') }}</dt>
                <dd class="text-2xl font-semibold" data-rate="payment_checkout">{{ $rates['payment_checkout'] }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('admin.analytics.rate_payment_view') }}</dt>
                <dd class="text-2xl font-semibold" data-rate="payment_view">{{ $rates['payment_view'] }}</dd>
            </div>
        </dl>

        <div class="mt-8 grid gap-8 xl:grid-cols-2">
            <div>
                <h3 class="text-sm font-semibold">{{ __('admin.analytics.per_tour') }}</h3>

                @if ($perTour === [])
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">{{ __('admin.analytics.no_data') }}</p>
                @else
                    <table class="mt-3 w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-white/10">
                                <th scope="col" class="py-2 pr-3 font-medium">{{ __('admin.analytics.tour') }}</th>
                                <th scope="col" class="py-2 pr-3 font-medium">{{ __('admin.analytics.views') }}</th>
                                <th scope="col" class="py-2 pr-3 font-medium">{{ __('admin.analytics.checkouts') }}</th>
                                <th scope="col" class="py-2 pr-3 font-medium">{{ __('admin.analytics.payments') }}</th>
                                <th scope="col" class="py-2 font-medium">{{ __('admin.analytics.rate_payment_view') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($perTour as $tour)
                                <tr class="border-b border-gray-100 dark:border-white/5">
                                    <td class="py-2 pr-3">{{ $tour['name'] }}</td>
                                    <td class="py-2 pr-3">{{ $tour['views'] }}</td>
                                    <td class="py-2 pr-3">{{ $tour['checkouts'] }}</td>
                                    <td class="py-2 pr-3">{{ $tour['payments'] }}</td>
                                    <td class="py-2">{{ $tour['rate'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            <div>
                <h3 class="text-sm font-semibold">{{ __('admin.analytics.trend') }}</h3>

                <table class="mt-3 w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 dark:border-white/10">
                            <th scope="col" class="py-2 pr-3 font-medium">{{ __('admin.analytics.day') }}</th>
                            <th scope="col" class="py-2 pr-3 font-medium">{{ __('admin.analytics.views') }}</th>
                            <th scope="col" class="py-2 pr-3 font-medium">{{ __('admin.analytics.checkouts') }}</th>
                            <th scope="col" class="py-2 font-medium">{{ __('admin.analytics.payments') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($trend as $day)
                            <tr class="border-b border-gray-100 dark:border-white/5">
                                <td class="py-1 pr-3 whitespace-nowrap">{{ $day['day'] }}</td>
                                <td class="py-1 pr-3">
                                    <span class="flex items-center gap-2">
                                        <span aria-hidden="true" class="h-2 rounded bg-teal-600" style="width: {{ $day['bar'] }}%"></span>
                                        <span>{{ $day['views'] }}</span>
                                    </span>
                                </td>
                                <td class="py-1 pr-3">{{ $day['checkouts'] }}</td>
                                <td class="py-1">{{ $day['payments'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
