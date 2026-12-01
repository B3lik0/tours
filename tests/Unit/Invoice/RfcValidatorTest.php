<?php

namespace Tests\Unit\Invoice;

use App\Services\Invoice\RfcValidator;
use Tests\TestCase;

class RfcValidatorTest extends TestCase
{
    public function test_legal_entity_rfcs_are_valid(): void
    {
        $this->assertTrue(RfcValidator::isValid('ABC010101AB1'));
        $this->assertTrue(RfcValidator::isValid('ÑAB010101AB1'));
        $this->assertTrue(RfcValidator::isValid('A&B010101AB1'));
    }

    public function test_natural_person_rfcs_are_valid(): void
    {
        $this->assertTrue(RfcValidator::isValid('ABCD010101AB1'));
    }

    public function test_the_generic_rfcs_are_valid(): void
    {
        $this->assertTrue(RfcValidator::isValid('XAXX010101000'));
        $this->assertTrue(RfcValidator::isValid('XEXX010101000'));
        $this->assertTrue(RfcValidator::isValid('xaxx010101000'));
    }

    public function test_lowercase_and_surrounding_spaces_are_normalized(): void
    {
        $this->assertSame('ABCD010101AB1', RfcValidator::normalize('  abcd010101ab1  '));
        $this->assertTrue(RfcValidator::isValid('abcd010101ab1'));
    }

    public function test_rfcs_with_the_wrong_length_are_rejected(): void
    {
        $this->assertFalse(RfcValidator::isValid('AB010101AB1'));
        $this->assertFalse(RfcValidator::isValid('ABCDE010101AB1'));
        $this->assertFalse(RfcValidator::isValid('ABCD010101AB12'));
        $this->assertFalse(RfcValidator::isValid(''));
    }

    public function test_the_embedded_date_must_be_a_real_calendar_date(): void
    {
        $this->assertFalse(RfcValidator::isValid('ABC991301AB1'));
        $this->assertFalse(RfcValidator::isValid('ABC010132AB1'));
        $this->assertFalse(RfcValidator::isValid('ABC010230AB1'));
        $this->assertFalse(RfcValidator::isValid('ABC010100AB1'));
        $this->assertFalse(RfcValidator::isValid('ABC000230AB1'));
        // Ñ is multibyte: the date must still be read by characters, not bytes.
        $this->assertFalse(RfcValidator::isValid('ÑAB010132AB1'));
        $this->assertFalse(RfcValidator::isValid('ÑÑAB010132AB1'));
    }

    public function test_the_century_ambiguity_is_accepted(): void
    {
        // 29 February exists in 2000 but not in 1900, and 99 is not a leap year in either century.
        $this->assertTrue(RfcValidator::isValid('ABC000229AB1'));
        $this->assertFalse(RfcValidator::isValid('ABC990229AB1'));
    }

    public function test_forbidden_characters_are_rejected(): void
    {
        $this->assertFalse(RfcValidator::isValid('AB-010101AB1'));
        $this->assertFalse(RfcValidator::isValid('ABC 010101AB1'));
        $this->assertFalse(RfcValidator::isValid('ABC010101AB!'));
        $this->assertFalse(RfcValidator::isValid('ABC010101ABÑ'));
        $this->assertFalse(RfcValidator::isValid('ABC.010101AB1'));
    }
}
