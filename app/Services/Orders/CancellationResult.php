<?php

namespace App\Services\Orders;

use App\Models\Refund;

final class CancellationResult
{
    public function __construct(
        public readonly ?Refund $refund,
        public readonly ?string $refundError = null,
    ) {}
}
