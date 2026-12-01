<?php

namespace App\Services\Invoice;

use RuntimeException;

final class InvoiceRequestException extends RuntimeException
{
    private function __construct(public readonly bool $alreadyRequested)
    {
        parent::__construct();
    }

    public static function alreadyRequested(): self
    {
        return new self(true);
    }

    public static function failed(): self
    {
        return new self(false);
    }
}
