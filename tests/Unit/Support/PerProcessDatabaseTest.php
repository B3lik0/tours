<?php

namespace Tests\Unit\Support;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tests\Support\PerProcessDatabase;

class PerProcessDatabaseTest extends TestCase
{
    public function test_it_appends_laravels_per_process_suffix(): void
    {
        $this->assertSame('tours_test_l13_test_4', PerProcessDatabase::name('tours_test_l13', 4));
        $this->assertSame('tours_test_test_1', PerProcessDatabase::name('tours_test', '1'));
    }

    public function test_it_refuses_a_base_database_outside_the_test_prefix(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PerProcessDatabase::name('tours', 1);
    }

    public function test_it_refuses_a_non_numeric_token(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PerProcessDatabase::name('tours_test_l13', 'one');
    }
}
