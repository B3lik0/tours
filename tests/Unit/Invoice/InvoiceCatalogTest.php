<?php

namespace Tests\Unit\Invoice;

use Tests\TestCase;

class InvoiceCatalogTest extends TestCase
{
    public function test_the_tax_regime_catalog_has_the_expected_sat_codes(): void
    {
        $codes = array_map('strval', array_keys(config('invoice.tax_regimes')));

        $this->assertSame([
            '601', '603', '605', '606', '607', '608', '610', '611', '612', '614',
            '615', '616', '620', '621', '622', '623', '624', '625', '626',
        ], $codes);

        foreach (config('invoice.tax_regimes') as $name) {
            $this->assertNotSame('', trim((string) $name));
        }
    }

    public function test_the_cfdi_use_catalog_has_the_expected_codes(): void
    {
        $codes = array_map('strval', array_keys(config('invoice.cfdi_uses')));

        $this->assertSame([
            'G01', 'G02', 'G03',
            'I01', 'I02', 'I03', 'I04', 'I05', 'I06', 'I07', 'I08',
            'D01', 'D02', 'D03', 'D04', 'D05', 'D06', 'D07', 'D08', 'D09', 'D10',
            'S01', 'CP01', 'CN01',
        ], $codes);

        foreach (config('invoice.cfdi_uses') as $name) {
            $this->assertNotSame('', trim((string) $name));
        }
    }
}
