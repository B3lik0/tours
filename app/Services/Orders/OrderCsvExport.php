<?php

namespace App\Services\Orders;

use App\Models\Order;
use App\Services\TourContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams the bookings list as CSV without loading the whole query in memory.
 */
final class OrderCsvExport
{
    public const CHUNK_SIZE = 200;

    /**
     * @return array<int, string>
     */
    public function headers(): array
    {
        return [
            __('admin.bookings.csv.booking_code'),
            __('admin.bookings.csv.state'),
            __('admin.bookings.csv.created_at'),
            __('admin.bookings.csv.contact_name'),
            __('admin.bookings.csv.contact_email'),
            __('admin.bookings.csv.contact_phone'),
            __('admin.bookings.csv.tour'),
            __('admin.bookings.csv.departure_date'),
            __('admin.bookings.csv.departure_time'),
            __('admin.bookings.csv.participants'),
            __('admin.bookings.csv.total'),
            __('admin.bookings.csv.currency'),
            __('admin.bookings.csv.refunded_total'),
        ];
    }

    public function download(Builder $query): StreamedResponse
    {
        Gate::authorize('export', Order::class);

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $this->headers(), ',', '"', '');
            // Reorder because chunkById adds its own primary key ordering.
            $query->with([
                'items.departure.tour.translations',
                'items.lines.category',
                'refunds',
            ])->reorder()->chunkById(self::CHUNK_SIZE, function ($orders) use ($output): void {
                foreach ($orders as $order) {
                    foreach ($this->rows($order) as $row) {
                        fputcsv($output, $this->neutralize($row), ',', '"', '');
                    }
                }
            });

            fclose($output);
        }, 'bookings-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * One CSV row per ordered departure (order item).
     *
     * @return iterable<int, array<int, string|int>>
     */
    public function rows(Order $order): iterable
    {
        $order->loadMissing([
            'items.departure.tour.translations',
            'items.lines.category',
            'refunds',
        ]);

        $refunded = (int) $order->refunds
            ->where('estado_codigo', '!=', 'fallido')
            ->sum('amount');

        if ($order->items->isEmpty()) {
            yield [
                $order->booking_code,
                __('admin.bookings.order_status.'.$order->estado_codigo),
                $order->created_at?->format('Y-m-d H:i:s') ?? '',
                $order->contact_name,
                $order->contact_email,
                $order->contact_phone ?? '',
                '',
                '',
                '',
                '',
                (int) $order->total,
                $order->moneda_codigo,
                $refunded,
            ];

            return;
        }

        foreach ($order->items as $item) {
            $departure = $item->departure;
            $timezone = $departure?->tour?->timezone;
            $tourName = $departure?->tour !== null
                ? (TourContent::field($departure->tour, 'name', app()->getLocale()) ?? $departure->tour->slug)
                : '';

            $participants = $item->lines
                ->map(fn ($line) => $line->name.' x'.$line->quantity)
                ->implode('; ');

            yield [
                $order->booking_code,
                __('admin.bookings.order_status.'.$order->estado_codigo),
                $order->created_at?->format('Y-m-d H:i:s') ?? '',
                $order->contact_name,
                $order->contact_email,
                $order->contact_phone ?? '',
                $tourName,
                $departure !== null && $timezone !== null
                    ? $departure->starts_at->copy()->setTimezone($timezone)->format('Y-m-d')
                    : '',
                $departure !== null && $timezone !== null
                    ? $departure->starts_at->copy()->setTimezone($timezone)->format('H:i')
                    : '',
                $participants,
                (int) $order->total,
                $order->moneda_codigo,
                $refunded,
            ];
        }
    }

    /**
     * Prefixes cells that a spreadsheet would evaluate as a formula.
     *
     * @param  array<int, string|int>  $row
     * @return array<int, string>
     */
    public function neutralize(array $row): array
    {
        return array_map(function (string|int $value): string {
            $value = (string) $value;

            return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
        }, $row);
    }
}
