<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Calendar\CalendarLinks;
use Illuminate\Http\Response;

class BookingCalendarController extends Controller
{
    public function __invoke(string $locale, string $token, CalendarLinks $links): Response
    {
        $order = Order::query()->where('public_token', $token)->first();

        abort_if($order === null, 404);
        abort_unless($order->estado_codigo === 'confirmada', 404);

        $events = $links->events($order);

        abort_if($events === [], 404);

        return response($links->ics($events), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8; method=PUBLISH',
            'Content-Disposition' => 'inline; filename="tours-'.$order->booking_code.'.ics"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
