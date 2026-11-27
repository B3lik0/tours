<?php

namespace App\Services\Account;

use App\Models\Departure;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/**
 * "My bookings" data: ownership linking (AUTH-4), the visible order states and
 * the upcoming / past / cancelled grouping used by the account page.
 */
final class Bookings
{
    public const PER_PAGE = 10;

    /** Pending and expired orders belong to abandoned checkouts. */
    public const STATES = ['confirmada', 'cancelada', 'reembolsada', 'pagada_sin_cupo'];

    public const CANCELLED_STATES = ['cancelada', 'reembolsada'];

    /**
     * AUTH-4: guest orders are linked by verified email. Orders that already
     * belong to another account are never touched.
     */
    public static function linkGuestOrders(User $user): int
    {
        if ($user->hasVerifiedEmail() === false || trim($user->email) === '') {
            return 0;
        }

        return Order::query()
            ->whereNull('user_id')
            ->whereRaw('LOWER(contact_email) = ?', [Str::lower($user->email)])
            ->update(['user_id' => $user->id]);
    }

    public static function forUser(User $user): LengthAwarePaginator
    {
        $latestDeparture = Departure::query()
            ->select('departure.starts_at')
            ->join('order_item', 'order_item.departure_id', '=', 'departure.id')
            ->whereColumn('order_item.order_id', 'order.id')
            ->orderByDesc('departure.starts_at')
            ->limit(1);

        return Order::query()
            ->where('user_id', $user->id)
            ->whereIn('estado_codigo', self::STATES)
            ->with([
                'items.departure.tour.translations',
                'items.lines.category.translations',
            ])
            ->orderByDesc($latestDeparture)
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);
    }

    /**
     * @param  iterable<int, Order>  $orders
     * @return array{upcoming: list<Order>, past: list<Order>, cancelled: list<Order>}
     */
    public static function group(iterable $orders): array
    {
        $groups = ['upcoming' => [], 'past' => [], 'cancelled' => []];

        foreach ($orders as $order) {
            $groups[self::groupKey($order)][] = $order;
        }

        return $groups;
    }

    public static function groupKey(Order $order): string
    {
        if (in_array($order->estado_codigo, self::CANCELLED_STATES, true)) {
            return 'cancelled';
        }

        $latest = $order->items
            ->map(fn ($item) => $item->departure?->starts_at)
            ->filter()
            ->sortDesc()
            ->first();

        return $latest !== null && $latest->isFuture() ? 'upcoming' : 'past';
    }
}
