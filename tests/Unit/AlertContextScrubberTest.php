<?php

namespace Tests\Unit;

use App\Services\Alerts\AlertContextScrubber;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class AlertContextScrubberTest extends TestCase
{
    public function test_credentials_and_contact_keys_are_replaced(): void
    {
        $context = (new AlertContextScrubber)->scrub([
            'order_id' => 42,
            'secret' => 'super-secret',
            'token' => 'tok_123',
            'api_key' => 'sk_live_123',
            'password' => 'hunter2',
            'authorization' => 'Bearer abc',
            'email' => 'ana@example.com',
            'phone' => '+52 998 123 4567',
            'card_number' => '4242424242424242',
            'customer_email' => 'ana@example.com',
        ]);

        $this->assertSame(42, $context['order_id']);
        $this->assertSame(AlertContextScrubber::REDACTED, $context['secret']);
        $this->assertSame(AlertContextScrubber::REDACTED, $context['token']);
        $this->assertSame(AlertContextScrubber::REDACTED, $context['api_key']);
        $this->assertSame(AlertContextScrubber::REDACTED, $context['password']);
        $this->assertSame(AlertContextScrubber::REDACTED, $context['authorization']);
        $this->assertSame(AlertContextScrubber::REDACTED, $context['email']);
        $this->assertSame(AlertContextScrubber::REDACTED, $context['phone']);
        $this->assertSame(AlertContextScrubber::REDACTED, $context['card_number']);
        $this->assertSame(AlertContextScrubber::REDACTED, $context['customer_email']);
    }

    public function test_nested_arrays_are_scrubbed_recursively(): void
    {
        $context = (new AlertContextScrubber)->scrub([
            'payment' => [
                'amount' => 150000,
                'card' => ['last4' => '4242'],
                'customer' => ['email' => 'ana@example.com', 'name' => 'Ana'],
            ],
        ]);

        $this->assertSame(150000, $context['payment']['amount']);
        $this->assertSame(AlertContextScrubber::REDACTED, $context['payment']['card']);
        $this->assertSame(AlertContextScrubber::REDACTED, $context['payment']['customer']['email']);
        $this->assertSame(AlertContextScrubber::REDACTED, $context['payment']['customer']['name']);
    }

    public function test_safe_values_survive_untouched(): void
    {
        $context = (new AlertContextScrubber)->scrub([
            'order_id' => 7,
            'booking_code' => 'BK12345678',
            'amount' => 150000,
            'currency' => 'MXN',
            'paid' => true,
            'nothing' => null,
        ]);

        $this->assertSame([
            'order_id' => 7,
            'booking_code' => 'BK12345678',
            'amount' => 150000,
            'currency' => 'MXN',
            'paid' => true,
            'nothing' => null,
        ], $context);
    }

    public function test_objects_are_reduced_to_their_class_name(): void
    {
        $context = (new AlertContextScrubber)->scrub([
            'error' => new RuntimeException('contains an API key sk_live_123'),
        ]);

        $this->assertSame(RuntimeException::class, $context['error']);
        $this->assertStringNotContainsString('sk_live_123', json_encode($context));
    }

    public function test_long_strings_are_truncated(): void
    {
        $context = (new AlertContextScrubber)->scrub(['note' => str_repeat('a', 900)]);

        $this->assertSame(500, mb_strlen($context['note']));
    }
}
