<?php

namespace App\Services\Checkout;

final readonly class ConfirmationOutcome
{
    public const DUPLICATE = 'duplicate';

    public const IGNORED = 'ignored';

    public const CONFIRMED = 'confirmed';

    public const CONFIRMED_LATE = 'confirmed_late';

    public const PAID_WITHOUT_CAPACITY = 'paid_without_capacity';

    public function __construct(
        public string $status,
        public ?int $refundId = null,
    ) {}

    public function isConfirmed(): bool
    {
        return in_array($this->status, [self::CONFIRMED, self::CONFIRMED_LATE], true);
    }
}
