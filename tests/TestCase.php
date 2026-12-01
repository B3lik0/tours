<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\ParallelTesting;
use Livewire\Features\SupportDisablingBackButtonCache\SupportDisablingBackButtonCache;
use RuntimeException;
use Tests\Support\PerProcessDatabase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // Livewire sets this static flag when a component boots. A test that
        // boots a component without an HTTP response leaves it set and the
        // next test's response would inherit the back-button cache headers.
        if (class_exists(SupportDisablingBackButtonCache::class)) {
            SupportDisablingBackButtonCache::$disableBackButtonCache = false;
        }

        parent::setUp();
    }

    /**
     * Register the parallel isolation hook once per test application.
     *
     * Resolving the facade here boots Laravel's parallel service provider
     * first, so its own setUpTestCase callbacks (per-process database and
     * compiled views) run before this one. This hook then proves the test is
     * really connected to its process database instead of the shared base.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        ParallelTesting::setUpTestCase(function ($testCase): void {
            $token = ParallelTesting::token();

            if (! $token) {
                return;
            }

            // Laravel only switches tests that use a database trait; the rest
            // never open a connection, so there is nothing to compare.
            $uses = class_uses_recursive(get_class($testCase));

            $databaseTraits = [
                DatabaseMigrations::class,
                DatabaseTransactions::class,
                DatabaseTruncation::class,
                RefreshDatabase::class,
            ];

            if (! Arr::hasAny($uses, $databaseTraits)) {
                return;
            }

            $base = getenv('DB_DATABASE');
            $expected = PerProcessDatabase::name(is_string($base) ? $base : '', $token);
            $actual = DB::connection()->getDatabaseName();

            if ($actual !== $expected) {
                throw new RuntimeException(
                    "Parallel tests are connected to [{$actual}] instead of [{$expected}]. "
                    .'Refusing to run against a shared database.'
                );
            }
        });

        return $app;
    }
}
