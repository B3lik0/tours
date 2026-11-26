<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MoneyColumnsTest extends TestCase
{
    use RefreshDatabase;

    public function test_money_and_percentage_columns_are_integer_types(): void
    {
        $columns = [
            ['category_price', 'base_price'],
            ['departure_price', 'base_price'],
            ['order', 'total'],
            ['payment', 'amount'],
            ['order_item', 'subtotal'],
            ['order_item_line', 'base_price'],
            ['order_item_line', 'public_price'],
            ['order_item_line', 'fee_percentage_bp'],
            ['refund', 'amount'],
            ['tour_warning', 'amount'],
            ['fee_amortization_config', 'percentage_bp'],
        ];

        foreach ($columns as [$table, $column]) {
            $definition = DB::selectOne(
                'SELECT DATA_TYPE AS data_type, COLUMN_TYPE AS column_type
                 FROM information_schema.columns
                 WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
                [$table, $column]
            );

            $this->assertNotNull($definition, "Column {$table}.{$column} does not exist.");
            $this->assertContains(
                $definition->data_type,
                ['tinyint', 'smallint', 'mediumint', 'int', 'bigint'],
                "Column {$table}.{$column} must be an integer, got {$definition->data_type}."
            );
            $this->assertStringContainsString(
                'unsigned',
                $definition->column_type,
                "Column {$table}.{$column} must be unsigned."
            );
        }
    }
}
