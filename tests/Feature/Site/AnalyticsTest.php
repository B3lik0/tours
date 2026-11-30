<?php

namespace Tests\Feature\Site;

use App\Models\AnalyticsEvent;
use App\Models\Tour;
use App\Models\User;
use App\Services\Analytics\Analytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private const TOUR_URL = '/es/tours/isla-mujeres-catamaran';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_tour_view_is_recorded_with_a_session_hash_and_no_personal_data(): void
    {
        $this->get(self::TOUR_URL)->assertOk();

        $event = AnalyticsEvent::query()->sole();
        $tour = Tour::query()->where('slug', 'isla-mujeres-catamaran')->firstOrFail();

        $this->assertSame(Analytics::TOUR_VIEW, $event->tipo_evento_codigo);
        $this->assertSame($tour->id, $event->tour_id);
        $this->assertNull($event->order_id);
        $this->assertSame('es', $event->locale);
        $this->assertSame('MXN', $event->moneda_codigo);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $event->visitor_hash);

        $stored = json_encode($event->getAttributes(), JSON_THROW_ON_ERROR);

        $this->assertStringNotContainsString('127.0.0.1', $stored);
        $this->assertStringNotContainsString('Mozilla', $stored);
        $this->assertStringNotContainsString('ana@example.com', $stored);
    }

    public function test_the_visitor_hash_is_an_hmac_of_the_session_id(): void
    {
        $tour = Tour::query()->where('slug', 'isla-mujeres-catamaran')->firstOrFail();

        $this->useSession('fixed-analytics-session-id-000000000000');

        $sessionId = app('session')->driver()->getId();

        app(Analytics::class)->record(Analytics::TOUR_VIEW, [
            'tour_id' => $tour->id,
            'locale' => 'es',
        ]);

        $this->assertNotEmpty($sessionId);
        $this->assertSame(
            hash_hmac('sha256', $sessionId, (string) config('app.key')),
            AnalyticsEvent::query()->sole()->visitor_hash
        );
    }

    public function test_a_regular_browser_is_tracked_but_a_crawler_is_not(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36')
            ->get(self::TOUR_URL)
            ->assertOk();

        $this->assertSame(1, AnalyticsEvent::query()->count());

        $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)')
            ->get('/es/tours/chichen-itza-clasico')
            ->assertOk();

        $this->withHeader('User-Agent', 'Mozilla/5.0 HeadlessChrome/120.0')
            ->get('/es/tours/cenotes-sagrados')
            ->assertOk();

        $this->assertSame(1, AnalyticsEvent::query()->count());
    }

    public function test_staff_and_admins_are_not_tracked(): void
    {
        $staff = User::factory()->create(['rol_id' => 'staff', 'activo' => true]);
        $admin = User::factory()->create(['rol_id' => 'admin', 'activo' => true]);

        $this->actingAs($staff)->get(self::TOUR_URL)->assertOk();
        $this->actingAs($admin)->get(self::TOUR_URL)->assertOk();

        $this->assertSame(0, AnalyticsEvent::query()->count());
    }

    public function test_a_customer_user_is_tracked(): void
    {
        $customer = User::factory()->create(['rol_id' => 'customer', 'activo' => true]);

        $this->actingAs($customer)->get(self::TOUR_URL)->assertOk();

        $this->assertSame(1, AnalyticsEvent::query()->count());
    }

    public function test_tour_views_are_deduplicated_for_30_minutes_per_visitor_and_tour(): void
    {
        $tour = Tour::query()->where('slug', 'isla-mujeres-catamaran')->firstOrFail();
        $other = Tour::query()->where('slug', 'chichen-itza-clasico')->firstOrFail();

        $this->useSession('dedupe-analytics-session-id-0000000000');

        $analytics = app(Analytics::class);

        $analytics->record(Analytics::TOUR_VIEW, ['tour_id' => $tour->id]);
        $analytics->record(Analytics::TOUR_VIEW, ['tour_id' => $tour->id]);

        $this->assertSame(1, AnalyticsEvent::query()->count());

        $analytics->record(Analytics::TOUR_VIEW, ['tour_id' => $other->id]);

        $this->assertSame(2, AnalyticsEvent::query()->count());

        $this->travel(29)->minutes();
        $analytics->record(Analytics::TOUR_VIEW, ['tour_id' => $tour->id]);
        $this->assertSame(2, AnalyticsEvent::query()->count());

        $this->travel(2)->minutes();
        $analytics->record(Analytics::TOUR_VIEW, ['tour_id' => $tour->id]);
        $this->assertSame(3, AnalyticsEvent::query()->count());
    }

    public function test_the_service_never_throws_when_the_database_rejects_the_event(): void
    {
        app(Analytics::class)->record('type_that_does_not_exist', [
            'tour_id' => Tour::query()->value('id'),
        ]);

        $this->assertSame(0, AnalyticsEvent::query()->count());
    }

    private function useSession(string $sessionId): void
    {
        $session = app('session')->driver();
        $session->setId($sessionId);
        $session->start();

        $request = Request::create('/es');
        $request->setLaravelSession($session);

        $this->app->instance('request', $request);
    }
}
