<?php

namespace Tests\Feature\Site;

use App\Models\TipoEventoAnalitica;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AnalyticsMigrationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_event_type_catalog_is_created_by_the_migration_without_a_seeder(): void
    {
        $this->assertSame(
            ['checkout_start', 'payment_completed', 'tour_view'],
            TipoEventoAnalitica::query()->orderBy('codigo')->pluck('codigo')->all()
        );

        $this->assertTrue(TipoEventoAnalitica::query()->where('codigo', 'tour_view')->value('activo'));
        $this->assertSame('Vista del tour', TipoEventoAnalitica::query()->where('codigo', 'tour_view')->value('nombre'));
    }

    public function test_the_event_table_has_no_personal_data_columns(): void
    {
        $columns = Schema::getColumnListing('analytics_event');

        foreach (['ip', 'ip_address', 'user_agent', 'email', 'user_id', 'session_id'] as $forbidden) {
            $this->assertNotContains($forbidden, $columns);
        }

        $this->assertContains('visitor_hash', $columns);
        $this->assertContains('occurred_at', $columns);
    }
}
