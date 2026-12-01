<?php

namespace Tests\Support;

use RuntimeException;

/**
 * Refuses to start a test run that could touch a non-test database.
 *
 * This runs from tests/bootstrap.php, before PHPUnit creates an application
 * or opens a database connection, both in serial and in every parallel
 * process, so a migrate:fresh can never reach the development database.
 */
final class TestEnvironmentGuard
{
    /**
     * Same shape the runner accepts: tours_test, tours_test_l13, or one of
     * Laravel's per-process databases (tours_test_l13_test_1).
     */
    public const DATABASE_PATTERN = '/^tours_test(_[a-z0-9]+)*$/';

    public static function assertSafe(?string $database, ?string $appEnv): void
    {
        if ($appEnv !== 'testing') {
            throw new RuntimeException(sprintf(
                'Refusing to run the test suite: APP_ENV is "%s" but tests must run with APP_ENV=testing. '
                .'Set the machine variable APP_ENV=testing or run through scripts/phpunit-host.ps1, which exports it.',
                $appEnv ?? 'unset',
            ));
        }

        if ($database === null || $database === '') {
            throw new RuntimeException(
                'Refusing to run the test suite: DB_DATABASE is not set. The test database must start with "tours_test" '
                .'(for example tours_test_l13). Pass -TestDb tours_test_l13 to scripts/phpunit-host.ps1.',
            );
        }

        if (! self::isTestDatabase($database)) {
            throw new RuntimeException(sprintf(
                'Refusing to run the test suite: DB_DATABASE is "%s" but the test database must start with "tours_test" '
                .'and only use lowercase letters, digits and underscores (for example tours_test_l13). '
                .'This guard stops migrate:fresh from touching a real database. Pass -TestDb tours_test_... to scripts/phpunit-host.ps1.',
                $database,
            ));
        }
    }

    public static function isTestDatabase(string $database): bool
    {
        return preg_match(self::DATABASE_PATTERN, $database) === 1;
    }
}
