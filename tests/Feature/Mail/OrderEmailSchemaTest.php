<?php

namespace Tests\Feature\Mail;

use App\Models\Order;
use Illuminate\Support\Facades\DB;

class OrderEmailSchemaTest extends MailTestCase
{
    public function test_checkout_stores_the_active_locale_on_the_order(): void
    {
        $order = $this->checkoutOrder('en');

        $this->assertSame('en', $order->locale);
        $this->assertSame('en', Order::query()->findOrFail($order->id)->locale);
    }

    public function test_the_order_has_the_email_tracking_columns(): void
    {
        $columns = collect(DB::select(
            'SELECT COLUMN_NAME AS name, DATA_TYPE AS type, IS_NULLABLE AS nullable, COLUMN_DEFAULT AS `default`, COLUMN_TYPE AS column_type
             FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ?',
            ['order']
        ))->keyBy('name');

        foreach ([
            'confirmation_email_sent_at',
            'confirmation_email_last_attempt_at',
            'internal_notice_sent_at',
            'late_payment_email_sent_at',
        ] as $column) {
            $this->assertTrue($columns->has($column), "Missing column order.{$column}");
            $this->assertSame('YES', $columns[$column]->nullable, "order.{$column} must be nullable");
            $this->assertSame('timestamp', $columns[$column]->type, "order.{$column} must be a timestamp");
        }

        $this->assertSame('tinyint', $columns['confirmation_email_attempts']->type);
        $this->assertStringContainsString('unsigned', $columns['confirmation_email_attempts']->column_type);
        $this->assertSame('0', (string) $columns['confirmation_email_attempts']->default);

        $this->assertSame('varchar', $columns['locale']->type);
        $this->assertSame('es', $columns['locale']->default);

        $foreignKey = DB::selectOne(
            'SELECT COLUMN_NAME AS column_name, REFERENCED_TABLE_NAME AS referenced_table
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
            ['order', 'locale']
        );

        $this->assertNotNull($foreignKey);
        $this->assertSame('idioma', $foreignKey->referenced_table);
    }
}
