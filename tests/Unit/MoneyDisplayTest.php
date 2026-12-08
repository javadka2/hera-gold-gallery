<?php

namespace Tests\Unit;

use Tests\TestCase;

class MoneyDisplayTest extends TestCase
{
    public function test_rials_are_converted_only_for_money_display(): void
    {
        app()->setLocale('en');
        config(['amir.currency' => 'Rial']);
        $this->assertSame('Toman', moneyDisplayUnit());
        $this->assertEquals(8766875, moneyDisplayAmount(87668750));
        $this->assertSame('8,766,875', formatMoney(87668750));
        $this->assertSame('2,000,000', formatMoney(20000000));
        $this->assertSame('(250.05)', formatMoney(-2500.5));
        $this->assertSame('0.001', formatMoney('0.01'));
        $this->assertSame('0', formatMoney(0));
        $this->assertSame('5', formatNumber(5));
        $this->assertSame('1.235', formatNumber(1.235, 3));
    }

    public function test_other_currencies_are_not_divided_and_farsi_rial_is_recognized(): void
    {
        app()->setLocale('fa');
        config(['amir.currency' => 'ریال']);
        $this->assertSame('تومان', moneyDisplayUnit());
        $this->assertSame('۲٬۰۰۰٬۰۰۰', str_replace(',', '٬', formatMoney(20000000)));

        app()->setLocale('en');
        config(['amir.currency' => 'EUR']);
        $this->assertSame('EUR', moneyDisplayUnit());
        $this->assertSame('2,000,000', formatMoney(2000000));
    }
}
