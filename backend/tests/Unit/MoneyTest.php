<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_addition_keeps_four_decimals(): void
    {
        $this->assertSame('100.5000', Money::add('100.25', '0.25'));
    }

    public function test_subtraction_is_exact(): void
    {
        $this->assertSame('0.1000', Money::sub('0.3', '0.2'));
    }

    public function test_equality_uses_scale(): void
    {
        $this->assertTrue(Money::equals('1.0000', '1'));
        $this->assertFalse(Money::equals('1.0001', '1'));
    }

    public function test_multiplication_and_division(): void
    {
        $this->assertSame('12.0000', Money::mul('2.5', '4.8'));
        $this->assertSame('2.5000', Money::div('10', '4'));
    }
}
