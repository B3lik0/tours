<?php

namespace Tests\Feature\Checkout;

use App\Services\Checkout\CheckoutException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\AssertionFailedError;
use Tests\Feature\Checkout\Concerns\BuildsCheckout;
use Tests\TestCase;

abstract class CheckoutTestCase extends TestCase
{
    use BuildsCheckout;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootCheckoutEnvironment();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function assertCheckoutFails(string $expectedMessage, array $overrides = [], string $ip = '127.0.0.1'): CheckoutException
    {
        try {
            $this->startCheckout($overrides, $ip);
        } catch (CheckoutException $exception) {
            $this->assertStringContainsString($expectedMessage, $exception->getMessage());

            return $exception;
        }

        throw new AssertionFailedError('Checkout should have failed but it started.');
    }
}
