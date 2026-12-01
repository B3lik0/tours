<?php

namespace Tests\Unit\Seo;

use App\Services\Seo\StructuredData;
use Tests\TestCase;

class StructuredDataPriceTest extends TestCase
{
    public function test_minor_units_are_converted_to_a_two_decimal_string(): void
    {
        $this->assertSame('1500.00', StructuredData::price(150000));
        $this->assertSame('85.00', StructuredData::price(8500));
        $this->assertSame('0.99', StructuredData::price(99));
        $this->assertSame('0.00', StructuredData::price(0));
    }
}
