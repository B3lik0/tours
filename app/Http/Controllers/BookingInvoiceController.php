<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Invoice\InvoiceRequest;
use Illuminate\Contracts\View\View;

class BookingInvoiceController extends Controller
{
    public function __invoke(string $locale, string $token, InvoiceRequest $invoices): View
    {
        // Route dependencies are resolved positionally: $locale keeps $token aligned.
        $order = Order::query()->where('public_token', $token)->first();

        abort_if($order === null, 404);
        abort_unless($invoices->available($order), 404);

        return view('invoice.request', ['order' => $order]);
    }
}
