<?php

namespace App\Services\Invoice;

/**
 * Fiscal data for one invoice request. It only lives in the request and in the
 * outgoing email: never persist it, log it, cache it or queue it.
 */
final class InvoiceRequestData
{
    public function __construct(
        public readonly string $legalName,
        public readonly string $rfc,
        public readonly string $taxRegimeCode,
        public readonly string $postalCode,
        public readonly string $cfdiUseCode,
        public readonly string $email,
    ) {}
}
