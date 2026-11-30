<?php

namespace Tests\Feature\Admin;

use App\Filament\Widgets\AnalyticsFunnel;
use App\Models\AnalyticsEvent;
use App\Models\Tour;
use App\Services\Analytics\Analytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Admin\Concerns\AdminTestHelpers;
use Tests\TestCase;

class AnalyticsWidgetTest extends TestCase
{
    use AdminTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->withoutVite();
    }

    public function test_admin_sees_the_totals_and_conversion_rates(): void
    {
        $tour = $this->tour();

        $this->event(Analytics::TOUR_VIEW, $tour, now()->subDays(1));
        $this->event(Analytics::TOUR_VIEW, $tour, now()->subDays(2));
        $this->event(Analytics::CHECKOUT_START, $tour, now()->subDays(1));
        $this->event(Analytics::PAYMENT_COMPLETED, $tour, now());

        Livewire::actingAs($this->admin())
            ->test(AnalyticsFunnel::class)
            ->assertSee('Embudo')
            ->assertSeeHtml('data-total="tour_view">2</dd>')
            ->assertSeeHtml('data-total="checkout_start">1</dd>')
            ->assertSeeHtml('data-total="payment_completed">1</dd>')
            ->assertSeeHtml('data-rate="checkout_view">50.0%</dd>')
            ->assertSeeHtml('data-rate="payment_checkout">100.0%</dd>')
            ->assertSeeHtml('data-rate="payment_view">50.0%</dd>')
            ->assertSee('Chichén Itzá clásico');
    }

    public function test_zero_denominators_show_zero(): void
    {
        Livewire::actingAs($this->admin())
            ->test(AnalyticsFunnel::class)
            ->assertSeeHtml('data-rate="checkout_view">0</dd>')
            ->assertSeeHtml('data-rate="payment_checkout">0</dd>')
            ->assertSeeHtml('data-rate="payment_view">0</dd>');
    }

    public function test_staff_cannot_view_the_widget(): void
    {
        $this->actingAs($this->staff());

        $this->assertFalse(AnalyticsFunnel::canView());

        $this->get('/admin')
            ->assertOk()
            ->assertDontSee('Embudo');
    }

    public function test_admin_can_view_the_widget_on_the_dashboard(): void
    {
        $this->actingAs($this->admin());

        $this->assertTrue(AnalyticsFunnel::canView());

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Embudo');
    }

    public function test_the_period_filter_changes_the_totals(): void
    {
        $tour = $this->tour();

        $this->event(Analytics::TOUR_VIEW, $tour, now()->subDays(20));
        $this->event(Analytics::TOUR_VIEW, $tour, now()->subDays(2));

        Livewire::actingAs($this->admin())
            ->test(AnalyticsFunnel::class)
            ->assertSeeHtml('data-total="tour_view">2</dd>')
            ->set('period', '7')
            ->assertSeeHtml('data-total="tour_view">1</dd>')
            ->set('period', '90')
            ->assertSeeHtml('data-total="tour_view">2</dd>');
    }

    private function event(string $type, Tour $tour, \DateTimeInterface $occurredAt): AnalyticsEvent
    {
        return AnalyticsEvent::query()->create([
            'tipo_evento_codigo' => $type,
            'occurred_at' => $occurredAt,
            'tour_id' => $tour->id,
            'visitor_hash' => str_repeat('b', 64),
            'locale' => 'es',
            'moneda_codigo' => 'MXN',
        ]);
    }
}
