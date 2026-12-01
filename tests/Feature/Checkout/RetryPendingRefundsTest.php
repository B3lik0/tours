<?php

namespace Tests\Feature\Checkout;

use App\Models\AuditLog;
use App\Models\OperationalAlert as OperationalAlertRecord;
use App\Models\Refund;
use App\Services\Stripe\StripeGateway;
use App\Services\Stripe\StripeRefundResult;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Mockery;
use RuntimeException;
use Tests\Feature\Admin\Concerns\BuildsBookings;

class RetryPendingRefundsTest extends CheckoutTestCase
{
    use BuildsBookings;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_it_retries_a_pending_refund_with_the_same_key_and_completes_it(): void
    {
        $fixture = $this->bookingFixture();
        $refund = $this->refundFor($fixture);
        $this->ageRefund($refund, minutes: 5);

        $this->artisan('refunds:retry-pending')
            ->expectsOutputToContain('Retried 1 pending refund')
            ->assertSuccessful();

        $refund->refresh();

        $this->assertSame('completado', $refund->estado_codigo);
        $this->assertSame(1, $refund->retry_count);
        $this->assertSame(1, Refund::query()->count());

        $this->assertCount(1, $this->stripe->refunds);
        $this->assertSame($refund->idempotency_key, $this->stripe->refunds[0]['idempotency_key']);
        $this->assertSame((int) $refund->amount, $this->stripe->refunds[0]['payload']['amount']);

        $this->assertDatabaseHas('audit_log', [
            'action' => 'order.refund.completed',
            'entity_type' => 'order',
            'entity_id' => $fixture['order']->id,
        ]);
    }

    public function test_it_skips_completed_failed_and_out_of_window_refunds(): void
    {
        $fixture = $this->bookingFixture();

        $completed = $this->refundFor($fixture, ['estado_codigo' => 'completado']);
        $failed = $this->refundFor($fixture, ['estado_codigo' => 'fallido']);
        $tooYoung = $this->refundFor($fixture);
        $tooOld = $this->refundFor($fixture);

        $this->ageRefund($completed, minutes: 5);
        $this->ageRefund($failed, minutes: 5);
        $this->ageRefund($tooOld, days: 8);

        $this->artisan('refunds:retry-pending')
            ->expectsOutputToContain('Retried 0 pending refund')
            ->assertSuccessful();

        $this->assertCount(0, $this->stripe->refunds);
        $this->assertSame('completado', $completed->fresh()->estado_codigo);
        $this->assertSame('fallido', $failed->fresh()->estado_codigo);
        $this->assertSame('pendiente', $tooYoung->fresh()->estado_codigo);
        $this->assertSame('pendiente', $tooOld->fresh()->estado_codigo);
    }

    public function test_it_processes_at_most_twenty_five_refunds_per_run(): void
    {
        $fixture = $this->bookingFixture();

        for ($i = 0; $i < 30; $i++) {
            $this->ageRefund($this->refundFor($fixture), minutes: 5);
        }

        $this->artisan('refunds:retry-pending')->assertSuccessful();

        $this->assertCount(25, $this->stripe->refunds);
        $this->assertSame(25, Refund::query()->where('estado_codigo', 'completado')->count());
        $this->assertSame(5, Refund::query()->where('estado_codigo', 'pendiente')->count());

        $this->artisan('refunds:retry-pending')->assertSuccessful();

        $this->assertCount(30, $this->stripe->refunds);
        $this->assertSame(30, Refund::query()->where('estado_codigo', 'completado')->count());
    }

    public function test_it_stops_after_ten_attempts_and_raises_refund_stuck_pending(): void
    {
        $fixture = $this->bookingFixture();
        $refund = $this->refundFor($fixture, ['retry_count' => 9]);
        $this->ageRefund($refund, minutes: 5);
        $this->stripe->failRefund = true;

        $this->artisan('refunds:retry-pending')->assertSuccessful();

        $refund->refresh();
        $this->assertSame('pendiente', $refund->estado_codigo);
        $this->assertSame(10, $refund->retry_count);

        $alert = OperationalAlertRecord::query()->where('code', 'refund.stuck_pending')->sole();
        $this->assertSame('critical', $alert->severity);
        $this->assertSame((string) $refund->id, $alert->dedupe_key);
        $this->assertSame(10, $alert->context['retry_count']);

        $this->artisan('refunds:retry-pending')->assertSuccessful();

        $this->assertSame(10, $refund->fresh()->retry_count);
        $this->assertSame(1, OperationalAlertRecord::query()->where('code', 'refund.stuck_pending')->count());
    }

    public function test_a_refund_pending_for_twenty_four_hours_is_alerted_once(): void
    {
        $fixture = $this->bookingFixture();
        $refund = $this->refundFor($fixture);
        $this->ageRefund($refund, hours: 25);
        $this->stripe->failRefund = true;

        $this->artisan('refunds:retry-pending')->assertSuccessful();

        $alert = OperationalAlertRecord::query()->where('code', 'refund.stuck_pending')->sole();
        $this->assertSame('critical', $alert->severity);
        $this->assertGreaterThanOrEqual(24, $alert->context['age_hours']);

        $this->artisan('refunds:retry-pending')->assertSuccessful();

        $this->assertSame(2, $refund->fresh()->retry_count);
        $this->assertSame(1, OperationalAlertRecord::query()->where('code', 'refund.stuck_pending')->count());
    }

    public function test_two_runs_retry_with_the_same_stripe_idempotency_key(): void
    {
        $fixture = $this->bookingFixture();
        $refund = $this->refundFor($fixture);
        $this->ageRefund($refund, minutes: 5);

        $keys = [];
        $calls = 0;

        $gateway = Mockery::mock(StripeGateway::class);
        $gateway->shouldReceive('createRefund')
            ->andReturnUsing(function (array $payload, string $key) use (&$keys, &$calls): StripeRefundResult {
                $keys[] = $key;
                $calls++;

                if ($calls === 1) {
                    // The first process crashed after Stripe may have received it.
                    throw new RuntimeException('Simulated timeout');
                }

                return new StripeRefundResult('re_retry_same_key', 'succeeded');
            });
        $this->app->instance(StripeGateway::class, $gateway);

        $this->artisan('refunds:retry-pending')->assertSuccessful();
        $this->assertSame('pendiente', $refund->fresh()->estado_codigo);

        $this->artisan('refunds:retry-pending')->assertSuccessful();

        $this->assertSame('completado', $refund->fresh()->estado_codigo);
        $this->assertCount(2, $keys);
        $this->assertSame([$refund->idempotency_key], array_values(array_unique($keys)));
        $this->assertSame(1, Refund::query()->count());
        $this->assertSame(1, AuditLog::query()->where('action', 'order.refund.completed')->count());
    }

    /**
     * @param  array<string, mixed>  $fixture
     * @param  array<string, mixed>  $overrides
     */
    private function refundFor(array $fixture, array $overrides = []): Refund
    {
        return Refund::query()->create(array_merge([
            'order_id' => $fixture['order']->id,
            'payment_id' => $fixture['payment']->id,
            'amount' => 1000,
            'moneda_codigo' => $fixture['order']->moneda_codigo,
            'estado_codigo' => 'pendiente',
            'idempotency_key' => 'retry-'.Str::lower(Str::random(30)),
            'reason' => 'test',
        ], $overrides));
    }

    private function ageRefund(Refund $refund, int $days = 0, int $hours = 0, int $minutes = 0): void
    {
        Refund::query()->whereKey($refund->id)->update([
            'created_at' => now()->subDays($days)->subHours($hours)->subMinutes($minutes),
        ]);
    }
}
