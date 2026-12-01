<?php

namespace Tests\Unit\Support;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\TestEnvironmentGuard;

class TestEnvironmentGuardTest extends TestCase
{
    public function test_it_accepts_a_base_test_database(): void
    {
        TestEnvironmentGuard::assertSafe('tours_test_l13', 'testing');

        $this->addToAssertionCount(1);
    }

    public function test_it_accepts_one_of_laravels_per_process_databases(): void
    {
        TestEnvironmentGuard::assertSafe('tours_test_l13_test_4', 'testing');

        $this->addToAssertionCount(1);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function unsafeDatabases(): array
    {
        return [
            'development database' => ['tours'],
            'name that only looks like the prefix' => ['tours_testing'],
            'outside the grant' => ['tours_test-L13'],
            'nested database' => ['tours_test_l13_extra/../tours'],
        ];
    }

    #[DataProvider('unsafeDatabases')]
    public function test_it_refuses_a_database_outside_the_test_prefix(string $database): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('DB_DATABASE');

        TestEnvironmentGuard::assertSafe($database, 'testing');
    }

    public function test_it_refuses_a_missing_database(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('DB_DATABASE is not set');

        TestEnvironmentGuard::assertSafe(null, 'testing');
    }

    public function test_it_refuses_the_development_environment(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_ENV=testing');

        TestEnvironmentGuard::assertSafe('tours_test_l13', 'development');
    }
}
