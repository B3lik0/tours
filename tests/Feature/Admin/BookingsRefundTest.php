<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Refund;
use App\Services\Orders\RefundException;
use App\Services\Orders\RefundService;
use App\Services\Stripe\FakeStripeGateway;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\Feature\Admin\Concerns\BuildsBookings;
use Tests\TestCase;

class BookingsRefundTest extends TestCase
{
    use AdminTestHelpers;
    use BuildsBookings;
    use RefreshDatabase;

    private FakeStripeGateway $stripe;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();

        $this->stripe = app(FakeStripeGateway::class);
    }

    public function test_admin_can_issue_a_full_manual_refund_from_the_panel(): void
    {
        $fixture = $this->bookingFixture();
        $order = $fixture['order'];

        Livewire::actingAs($this->admin())
            ->test(ViewOrder::class, ['record' => $order->id])
            ->callAction('refund', data: [
                'amount' => $order->total,
                'reason' => 'Customer asked to cancel',
                'request_token' => 'token-full-refund',
            ]);

        $refund = Refund::query()->sole();

        $this->assertSame('completado', $refund->estado_codigo);
        $this->assertSame((int) $order->total, (int) $refund->amount);
        $this->assertSame($order->moneda_codigo, $refund->moneda_codigo);
        $this->assertSame($fixture['payment']->id, $refund->payment_id);

        $this->assertCount(1, $this->stripe->refunds);
        $this->assertSame((int) $order->total, $this->stripe->refunds[0]['payload']['amount']);
        $this->assertSame($fixture['payment']->stripe_payment_intent_id, $this->stripe->refunds[0]['payload']['payment_intent']);
        $this->assertSame($refund->idempotency_key, $this->stripe->refunds[0]['idempotency_key']);

        $this->assertTrue($this->hasAudit($order, 'order.refund.created'));
        $this->assertTrue($this->hasAudit($order, 'order.refund.completed'));
    }

    public function test_partial_refunds_keep_the_order_state_and_the_original_currency(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture(currency: 'USD');
        $order = $fixture['order'];
        $service = app(RefundService::class);

        $refund = $service->refund($order, 5000, 'Partial refund', 'token-partial-usd');

        $this->assertSame('completado', $refund->estado_codigo);
        $this->assertSame('USD', $refund->moneda_codigo);
        $this->assertSame(5000, (int) $refund->amount);
        $this->assertSame((int) $order->total, (int) $order->fresh()->total);
        $this->assertSame('confirmada', $order->fresh()->estado_codigo);
        $this->assertSame((int) $order->total - 5000, $service->available($order->fresh()));
        $this->assertSame(5000, $this->stripe->refunds[0]['payload']['amount']);
    }

    public function test_a_refund_above_the_paid_amount_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture();
        $order = $fixture['order'];
        $service = app(RefundService::class);

        try {
            $service->refund($order, (int) $order->total + 1, 'Too much', 'token-too-much');
            $this->fail('The refund should have been rejected.');
        } catch (RefundException $exception) {
            $this->assertStringContainsString('Disponible', $exception->getMessage());
        }

        $this->assertSame(0, Refund::query()->count());
        $this->assertCount(0, $this->stripe->refunds);
    }

    public function test_two_refunds_cannot_exceed_the_paid_amount(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture();
        $order = $fixture['order'];
        $service = app(RefundService::class);
        $paid = (int) $order->total;

        $first = $service->refund($order, $paid - 100000, 'First partial', 'token-first');
        $this->assertSame('completado', $first->estado_codigo);

        try {
            $service->refund($order, 150000, 'Second partial', 'token-second');
            $this->fail('The second refund should have exceeded the paid amount.');
        } catch (RefundException) {
            $this->assertTrue(true);
        }

        $this->assertSame(1, Refund::query()->count());
        $this->assertCount(1, $this->stripe->refunds);
        $this->assertSame(100000, $service->available($order->fresh()));
    }

    public function test_the_same_request_token_never_creates_a_second_refund_or_gateway_call(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture();
        $order = $fixture['order'];
        $service = app(RefundService::class);

        $first = $service->refund($order, 100000, 'Double click', 'same-token');
        $second = $service->refund($order, 100000, 'Double click', 'same-token');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Refund::query()->count());
        $this->assertCount(1, $this->stripe->refunds);
        $this->assertSame('completado', $second->estado_codigo);
    }

    public function test_an_unknown_gateway_outcome_keeps_the_refund_pending_and_retries_with_the_same_key(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture();
        $order = $fixture['order'];
        $service = app(RefundService::class);

        // A timeout or a generic error: Stripe may or may not have created the refund.
        $this->stripe->failRefund = true;

        try {
            $service->refund($order, 100000, 'Timeout', 'token-unknown');
            $this->fail('An unknown outcome must be reported to the admin.');
        } catch (RefundException $exception) {
            $this->assertStringContainsString('resultado', mb_strtolower($exception->getMessage()));
        }

        $refund = Refund::query()->sole();

        // Never `fallido`: that would free the amount and invite a second refund.
        $this->assertSame('pendiente', $refund->estado_codigo);
        $this->assertSame((int) $order->total - 100000, $service->available($order->fresh()));

        // Retrying with the SAME request token reuses the same idempotency key.
        $this->stripe->failRefund = false;
        $retried = $service->refund($order, 100000, 'Timeout', 'token-unknown');

        $this->assertSame(1, Refund::query()->count());
        $this->assertSame('completado', $retried->estado_codigo);
        $this->assertCount(1, $this->stripe->refunds);
        $this->assertSame($refund->idempotency_key, $this->stripe->refunds[0]['idempotency_key']);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('unknownOutcomeExceptions')]
    public function test_connection_and_server_errors_are_treated_as_unknown_outcomes(\Throwable $exception): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture();
        $service = app(RefundService::class);

        $this->stripe->refundException = $exception;

        try {
            $service->refund($fixture['order'], 100000, 'Network', 'token-network');
            $this->fail('The refund should report an unknown outcome.');
        } catch (RefundException) {
            // Expected.
        }

        $this->assertSame('pendiente', Refund::query()->sole()->estado_codigo);
    }

    public static function unknownOutcomeExceptions(): array
    {
        return [
            'connection error' => [\Stripe\Exception\ApiConnectionException::factory('Could not connect')],
            'stripe server error' => [\Stripe\Exception\UnknownApiErrorException::factory('Stripe unavailable', 503)],
        ];
    }

    public function test_a_gateway_failure_leaves_a_failed_refund_and_a_consistent_order(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture();
        $order = $fixture['order'];
        $service = app(RefundService::class);

        // A definite rejection from Stripe: nothing was refunded.
        $this->stripe->refundException = \Stripe\Exception\InvalidRequestException::factory('Charge already refunded', 400);

        try {
            $service->refund($order, 100000, 'Gateway down', 'token-failure');
            $this->fail('The refund should have failed.');
        } catch (RefundException $exception) {
            $this->assertStringContainsString('Stripe', $exception->getMessage());
        }

        $refund = Refund::query()->sole();

        $this->assertSame('fallido', $refund->estado_codigo);
        $this->assertNull($refund->stripe_refund_id);
        $this->assertSame('confirmada', $order->fresh()->estado_codigo);
        $this->assertSame((int) $order->total, $service->available($order->fresh()));
        $this->assertCount(0, $this->stripe->refunds);
        $this->assertTrue($this->hasAudit($order, 'order.refund.created'));
        $this->assertTrue($this->hasAudit($order, 'order.refund.failed'));

        $this->stripe->refundException = null;

        try {
            $service->refund($order, 100000, 'Gateway down', 'token-failure');
            $this->fail('A failed attempt must not report success when retried with the same token.');
        } catch (RefundException $exception) {
            $this->assertStringContainsString('ya falló', $exception->getMessage());
        }

        $this->assertSame(1, Refund::query()->count());
        $this->assertCount(0, $this->stripe->refunds);
        $this->assertSame('fallido', $refund->fresh()->estado_codigo);
    }

    public function test_a_failed_request_token_cannot_be_reported_as_a_successful_refund(): void
    {
        $this->actingAs($this->admin());

        $fixture = $this->bookingFixture();
        $order = $fixture['order'];
        $service = app(RefundService::class);

        $this->stripe->refundException = \Stripe\Exception\InvalidRequestException::factory('Charge already refunded', 400);

        try {
            $service->refund($order, 100000, 'First attempt', 'failed-token');
        } catch (RefundException) {
            // Expected: the row is marked as failed.
        }

        $this->stripe->refundException = null;

        try {
            $service->refund($order, 100000, 'Second attempt', 'failed-token');
            $this->fail('A failed request token should not be reused silently.');
        } catch (RefundException $exception) {
            $this->assertStringContainsString('falló', $exception->getMessage());
        }

        $this->assertSame('fallido', Refund::query()->sole()->estado_codigo);
        $this->assertCount(0, $this->stripe->refunds);
    }

    public function test_the_refund_action_generates_a_request_token_when_the_modal_opens(): void
    {
        $fixture = $this->bookingFixture();
        $order = $fixture['order'];

        Livewire::actingAs($this->admin())
            ->test(ViewOrder::class, ['record' => $order->id])
            ->callAction('refund', data: [
                'amount' => 5000,
                'reason' => 'Token generated by the modal',
            ]);

        $refund = Refund::query()->sole();

        $this->assertSame('completado', $refund->estado_codigo);
        $this->assertStringStartsWith('refund-'.$order->id.'-', $refund->idempotency_key);
        $this->assertSame($refund->idempotency_key, $this->stripe->refunds[0]['idempotency_key']);
    }

    public function test_staff_cannot_reach_the_refund_action_or_the_service(): void
    {
        $fixture = $this->bookingFixture();
        $order = $fixture['order'];
        $staff = $this->staff();

        Livewire::actingAs($staff)
            ->test(ViewOrder::class, ['record' => $order->id])
            ->assertActionHidden('refund');

        $this->actingAs($staff);

        try {
            app(RefundService::class)->refund($order, 1000, 'Nope', 'staff-token');
            $this->fail('The refund service should have rejected the staff user.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $this->assertSame(0, Refund::query()->count());
        $this->assertCount(0, $this->stripe->refunds);
    }

    private function hasAudit(Order $order, string $action): bool
    {
        return AuditLog::query()
            ->where('action', $action)
            ->where('entity_type', 'order')
            ->where('entity_id', $order->id)
            ->exists();
    }
}
