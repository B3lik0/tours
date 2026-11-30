<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Voucher\VoucherPdf;
use Illuminate\Http\Response;

class BookingVoucherController extends Controller
{
    public function __invoke(string $locale, string $token, VoucherPdf $vouchers): Response
    {
        $order = Order::query()->where('public_token', $token)->first();

        abort_if($order === null, 404);
        abort_unless($vouchers->available($order), 404);

        return response($vouchers->render($order, $locale), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="voucher-'.$order->booking_code.'.pdf"',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
