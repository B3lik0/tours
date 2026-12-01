<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MySqlDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_test_database_uses_mysql_and_row_locking_runs(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());
        // Each working tree may use its own test database (tours_test, tours_test_<task>).
        $this->assertStringStartsWith('tours_test', DB::connection()->getDatabaseName());

        DB::statement('DROP TEMPORARY TABLE IF EXISTS lock_probe');
        DB::statement('CREATE TEMPORARY TABLE lock_probe (id INT PRIMARY KEY)');
        DB::table('lock_probe')->insert(['id' => 1]);

        $row = DB::transaction(
            fn (): ?object => DB::table('lock_probe')->where('id', 1)->lockForUpdate()->first()
        );

        $this->assertNotNull($row);
        $this->assertSame(1, $row->id);
    }
}
