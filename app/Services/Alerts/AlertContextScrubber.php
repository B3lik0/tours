<?php

namespace App\Services\Alerts;

/**
 * Removes anything that must never leave the server inside an operational
 * alert: credentials, webhook payloads and customer contact data. It is a
 * plain class so the rules can be unit tested without the framework.
 */
final class AlertContextScrubber
{
    public const REDACTED = '[redacted]';

    /**
     * Keys that look like a credential, a card field, a webhook payload or a
     * customer identity are replaced instead of copied.
     */
    private const FORBIDDEN_KEY = '/(secret|token|key|password|authorization|auth|email|phone|telefono|correo|card|pan|cvc|cvv|payload|name|address)/i';

    private const MAX_STRING_LENGTH = 500;

    /**
     * @param  array<array-key, mixed>  $context
     * @return array<array-key, mixed>
     */
    public function scrub(array $context): array
    {
        $scrubbed = [];

        foreach ($context as $key => $value) {
            if (is_string($key) && preg_match(self::FORBIDDEN_KEY, $key) === 1) {
                $scrubbed[$key] = self::REDACTED;

                continue;
            }

            $scrubbed[$key] = $this->value($value);
        }

        return $scrubbed;
    }

    private function value(mixed $value): mixed
    {
        if (is_array($value)) {
            return $this->scrub($value);
        }

        if (is_string($value)) {
            return mb_substr($value, 0, self::MAX_STRING_LENGTH);
        }

        if (is_object($value)) {
            // Exceptions and SDK objects can carry request data; the class name is enough.
            return $value::class;
        }

        if (is_scalar($value) || $value === null) {
            return $value;
        }

        return get_debug_type($value);
    }
}
