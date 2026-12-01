<?php

declare(strict_types=1);

use Tests\Support\TestEnvironmentGuard;

require_once __DIR__.'/../vendor/autoload.php';

// Runs before PHPUnit builds the test suite or boots an application, in the
// serial run and in every parallel process (including ParaTest's main one).
TestEnvironmentGuard::assertSafe(
    getenv('DB_DATABASE') ?: null,
    getenv('APP_ENV') ?: null,
);
