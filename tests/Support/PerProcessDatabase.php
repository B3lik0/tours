<?php

namespace Tests\Support;

use InvalidArgumentException;

/**
 * Names the per-process database Laravel's parallel testing creates for a
 * ParaTest token: "<base>_test_<token>". The base must already be a test
 * database so the derived name stays inside the tours_test_% grant.
 */
final class PerProcessDatabase
{
    public static function name(string $baseDatabase, int|string $token): string
    {
        if (! TestEnvironmentGuard::isTestDatabase($baseDatabase)) {
            throw new InvalidArgumentException(
                "Base database [{$baseDatabase}] is not a test database (expected a name that starts with tours_test).",
            );
        }

        $token = (string) $token;

        if (preg_match('/^[1-9][0-9]*$/', $token) !== 1) {
            throw new InvalidArgumentException("Parallel token [{$token}] is not a positive integer.");
        }

        return "{$baseDatabase}_test_{$token}";
    }
}
