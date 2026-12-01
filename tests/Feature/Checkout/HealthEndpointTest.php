<?php

namespace Tests\Feature\Checkout;

use App\Models\OperationalAlert as OperationalAlertRecord;
use App\Models\Refund;
use App\Services\Alerts\SchedulerHeartbeat;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Admin\Concerns\BuildsBookings;

class HealthEndpointTest extends CheckoutTestCase
{
    use BuildsBookings;

    private const TOKEN = 'test-health-token';

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config(['app.health_token' => self::TOKEN]);
    }

    public function test_a_healthy_site_returns_200_and_the_expected_shape(): void
    {
        SchedulerHeartbeat::touch();

        $response = $this->get('/health/'.self::TOKEN);

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('database', true)
            ->assertJsonPath('unresolved_alerts', 0)
            ->assertJsonPath('pending_refunds', 0);

        $age = $response->json('scheduler_age_seconds');
        $this->assertIsInt($age);
        $this->assertGreaterThanOrEqual(0, $age);
        $this->assertLessThanOrEqual(1, $age);

        $this->assertNotNull(Cache::store('database')->get(SchedulerHeartbeat::CACHE_KEY));
        $this->assertSame(0, OperationalAlertRecord::query()->count());
    }

    public function test_a_stale_heartbeat_returns_503_and_raises_the_alert_once(): void
    {
        SchedulerHeartbeat::touch();
        $this->travel(11)->minutes();

        $this->get('/health/'.self::TOKEN)
            ->assertStatus(503)
            ->assertJsonPath('status', 'degraded')
            ->assertJsonPath('database', true);

        $alert = OperationalAlertRecord::query()->where('code', 'scheduler.stale')->sole();
        $this->assertSame('critical', $alert->severity);

        $this->get('/health/'.self::TOKEN)->assertStatus(503);

        $this->assertSame(1, OperationalAlertRecord::query()->where('code', 'scheduler.stale')->count());
    }

    public function test_a_missing_heartbeat_is_unhealthy_and_alerts(): void
    {
        $this->get('/health/'.self::TOKEN)
            ->assertStatus(503)
            ->assertJsonPath('status', 'degraded')
            ->assertJsonPath('scheduler_age_seconds', null);

        $this->assertSame(1, OperationalAlertRecord::query()->where('code', 'scheduler.stale')->count());
    }

    public function test_a_missing_or_wrong_token_is_a_404(): void
    {
        config(['app.health_token' => null]);
        $this->get('/health/whatever')->assertNotFound();

        config(['app.health_token' => self::TOKEN]);
        $this->get('/health/wrong-token')->assertNotFound();
        $this->get('/health/'.self::TOKEN)->assertStatus(503);
    }

    public function test_the_token_is_compared_in_constant_time(): void
    {
        $source = (string) file_get_contents(app_path('Http/Controllers/HealthController.php'));

        $this->assertStringContainsString('hash_equals', $source);
    }

    public function test_the_json_has_no_personal_data_and_shows_the_pending_counts(): void
    {
        SchedulerHeartbeat::touch();

        $fixture = $this->bookingFixture();
        $fixture['order']->forceFill([
            'contact_name' => 'Ana Traveler',
            'contact_email' => 'ana@example.com',
        ])->save();

        OperationalAlertRecord::query()->create([
            'code' => 'webhook.amount_mismatch',
            'severity' => 'error',
            'title' => 'Mismatch',
            'context' => ['order_id' => $fixture['order']->id],
            'occurred_at' => now(),
        ]);

        Refund::query()->create([
            'order_id' => $fixture['order']->id,
            'payment_id' => $fixture['payment']->id,
            'amount' => 1000,
            'moneda_codigo' => $fixture['order']->moneda_codigo,
            'estado_codigo' => 'pendiente',
            'idempotency_key' => 'health-refund',
        ]);

        $response = $this->get('/health/'.self::TOKEN);
        $response->assertOk()
            ->assertJsonPath('unresolved_alerts', 1)
            ->assertJsonPath('pending_refunds', 1);

        $this->assertSame(
            ['status', 'database', 'scheduler_age_seconds', 'unresolved_alerts', 'pending_refunds'],
            array_keys($response->json()),
        );

        $body = (string) $response->getContent();
        $this->assertStringNotContainsString('Ana Traveler', $body);
        $this->assertStringNotContainsString('ana@example.com', $body);
    }
}
