<?php

namespace App\Services\Voucher;

use App\Models\Order;
use App\Services\Checkout\TicketData;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Builds the printable voucher on demand. Nothing is stored: the route and the
 * confirmation email render the PDF from the order every time.
 *
 * Non-final so the email attachment failure path can be tested with a double.
 */
class VoucherPdf
{
    private const MEMORY_BUDGET = 256 * 1024 * 1024;

    public function available(Order $order): bool
    {
        return $order->estado_codigo === 'confirmada'
            && $order->items()->where('estado_codigo', 'confirmado')->exists();
    }

    public function render(Order $order, ?string $locale = null): string
    {
        $this->budget();

        $dompdf = new Dompdf(new Options($this->options()));
        $dompdf->setPaper('a4', 'portrait');
        $dompdf->loadHtml($this->html($order, $locale), 'UTF-8');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * The HTML is public because the PDF stream is compressed and tests (and
     * future previews) need to assert the content that goes into it.
     */
    public function html(Order $order, ?string $locale = null): string
    {
        $locale = $this->locale($order, $locale);
        $previous = app()->getLocale();
        app()->setLocale($locale);

        try {
            $ticket = TicketData::fromOrder($order, $locale, confirmedOnly: true);

            return view('pdf.voucher', [
                'ticket' => $ticket,
                'confirmationUrl' => route('checkout.success', [
                    'locale' => $locale,
                    'token' => $order->public_token,
                ]),
            ])->render();
        } finally {
            app()->setLocale($previous);
        }
    }

    private function locale(Order $order, ?string $locale): string
    {
        $locale ??= $order->locale;

        return in_array($locale, ['es', 'en'], true) ? $locale : 'es';
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        $chroot = array_values(array_filter([
            realpath(storage_path()),
            realpath(resource_path()),
        ], fn ($path): bool => is_string($path)));

        return array_merge((array) config('dompdf.options', []), [
            'chroot' => $chroot,
            'isRemoteEnabled' => false,
            'isHtml5ParserEnabled' => true,
            'enableJavascript' => false,
            'enablePhp' => false,
            'allowedProtocols' => ['data://' => ['rules' => []]],
            'defaultFont' => 'DejaVu Sans',
            'defaultPaperSize' => 'a4',
            'defaultPaperOrientation' => 'portrait',
        ]);
    }

    /**
     * One voucher is small, but a broken layout must not exhaust the host.
     */
    private function budget(): void
    {
        $current = $this->memoryLimitBytes((string) ini_get('memory_limit'));

        if ($current >= 0 && $current < self::MEMORY_BUDGET) {
            ini_set('memory_limit', (string) self::MEMORY_BUDGET);
        }

        // In the CLI (scheduler, tests) a limit would cap the whole process.
        if (! app()->runningInConsole()) {
            @set_time_limit(30);
        }
    }

    private function memoryLimitBytes(string $value): int
    {
        $value = trim($value);

        if ($value === '' || $value === '-1') {
            return -1;
        }

        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
