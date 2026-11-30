<?php

namespace App\Filament\Widgets;

use App\Models\AnalyticsEvent;
use App\Models\Tour;
use App\Services\Analytics\Analytics;
use App\Services\TourContent;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;

class AnalyticsFunnel extends Widget
{
    /** @var list<string> */
    private const PERIODS = ['7', '30', '90'];

    protected string $view = 'filament.widgets.analytics-funnel';

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 0;

    public string $period = '30';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    protected function getViewData(): array
    {
        $days = in_array($this->period, self::PERIODS, true) ? (int) $this->period : 30;
        $start = now()->subDays($days - 1)->startOfDay();

        $counts = AnalyticsEvent::query()
            ->where('occurred_at', '>=', $start)
            ->selectRaw('tipo_evento_codigo, count(*) as total')
            ->groupBy('tipo_evento_codigo')
            ->pluck('total', 'tipo_evento_codigo');

        $totals = [
            Analytics::TOUR_VIEW => (int) ($counts[Analytics::TOUR_VIEW] ?? 0),
            Analytics::CHECKOUT_START => (int) ($counts[Analytics::CHECKOUT_START] ?? 0),
            Analytics::PAYMENT_COMPLETED => (int) ($counts[Analytics::PAYMENT_COMPLETED] ?? 0),
        ];

        $rates = [
            'checkout_view' => $this->rate($totals[Analytics::CHECKOUT_START], $totals[Analytics::TOUR_VIEW]),
            'payment_checkout' => $this->rate($totals[Analytics::PAYMENT_COMPLETED], $totals[Analytics::CHECKOUT_START]),
            'payment_view' => $this->rate($totals[Analytics::PAYMENT_COMPLETED], $totals[Analytics::TOUR_VIEW]),
        ];

        return [
            'periods' => self::PERIODS,
            'days' => $days,
            'totals' => $totals,
            'rates' => $rates,
            'perTour' => $this->perTour($start),
            'trend' => $this->trend($start),
        ];
    }

    /**
     * @return list<array{name: string, views: int, checkouts: int, payments: int, rate: string}>
     */
    private function perTour(\DateTimeInterface $start): array
    {
        $rows = AnalyticsEvent::query()
            ->where('occurred_at', '>=', $start)
            ->whereNotNull('tour_id')
            ->selectRaw("tour_id,
                sum(case when tipo_evento_codigo = 'tour_view' then 1 else 0 end) as views,
                sum(case when tipo_evento_codigo = 'checkout_start' then 1 else 0 end) as checkouts,
                sum(case when tipo_evento_codigo = 'payment_completed' then 1 else 0 end) as payments")
            ->groupBy('tour_id')
            ->orderByDesc('views')
            ->get();

        $tours = Tour::query()
            ->with('translations')
            ->whereIn('id', $rows->pluck('tour_id'))
            ->get()
            ->keyBy('id');

        return $rows->map(function ($row) use ($tours): array {
            $tour = $tours->get((int) $row->tour_id);

            return [
                'name' => $tour !== null
                    ? (TourContent::field($tour, 'name') ?? $tour->slug)
                    : (string) $row->tour_id,
                'views' => (int) $row->views,
                'checkouts' => (int) $row->checkouts,
                'payments' => (int) $row->payments,
                'rate' => $this->rate((int) $row->payments, (int) $row->views),
            ];
        })->values()->all();
    }

    /**
     * @return list<array{day: string, views: int, checkouts: int, payments: int, bar: float}>
     */
    private function trend(\DateTimeInterface $start): array
    {
        $counts = AnalyticsEvent::query()
            ->where('occurred_at', '>=', $start)
            ->selectRaw('date(occurred_at) as day, tipo_evento_codigo, count(*) as total')
            ->groupBy('day', 'tipo_evento_codigo')
            ->get()
            ->groupBy('day');

        $trend = [];
        $cursor = Carbon::instance($start);
        $today = now()->startOfDay();

        while ($cursor->lte($today)) {
            $key = $cursor->toDateString();
            $dayCounts = $counts->get($key, collect());
            $byType = $dayCounts->pluck('total', 'tipo_evento_codigo');

            $trend[] = [
                'day' => $cursor->format('d/m'),
                'views' => (int) ($byType[Analytics::TOUR_VIEW] ?? 0),
                'checkouts' => (int) ($byType[Analytics::CHECKOUT_START] ?? 0),
                'payments' => (int) ($byType[Analytics::PAYMENT_COMPLETED] ?? 0),
                'bar' => 0.0,
            ];

            $cursor->addDay();
        }

        $max = max(1, max(array_column($trend, 'views')));

        foreach ($trend as $index => $day) {
            $trend[$index]['bar'] = round($day['views'] / $max * 100, 1);
        }

        return $trend;
    }

    private function rate(int $numerator, int $denominator): string
    {
        if ($denominator === 0) {
            return '0';
        }

        return number_format($numerator / $denominator * 100, 1, '.', '').'%';
    }
}
