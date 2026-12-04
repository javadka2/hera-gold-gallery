<?php

namespace Tests\Unit\Gold;

use App\Domain\Gold\Exact;
use App\Services\Gold\GoldPricingService;
use App\Support\Gold\GoldDecimalInput;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ExactPricingTest extends TestCase
{
    public function test_thousandth_of_gram_is_preserved(): void
    {
        $this->assertSame('1.235000', Exact::weight('1.235'));
        $this->assertSame('0.001000', Exact::weight('0.001'));
    }

    public function test_karat_is_converted_to_internal_fineness(): void
    {
        $this->assertSame('750.00', Exact::karatToFineness('18'));
        $this->assertSame('875.00', Exact::karatToFineness('21'));
        $this->assertSame('18.00', Exact::finenessToKarat('750'));
        $this->assertSame('1.166667', Exact::equivalent750('1.000', Exact::karatToFineness('21')));
    }

    public function test_rate_is_entered_in_toman_and_stored_in_rial(): void
    {
        $this->assertSame('80000000', Exact::tomanToRial('8000000'));
        $this->assertSame('8000000', Exact::rialToToman('80000000'));
    }

    public function test_gold_bot_reference_formula_matches_exactly(): void
    {
        $quote = (new GoldPricingService)->quote('3', '18', '80000000', '15', '7', '10');

        $this->assertSame('240000000', $quote['metal_base_rial']);
        $this->assertSame('36000000', $quote['making_fee_rial']);
        $this->assertSame('19320000', $quote['seller_profit_rial']);
        $this->assertSame('55320000', $quote['taxable_base_rial']);
        $this->assertSame('5532000', $quote['vat_rial']);
        $this->assertSame('300852000', $quote['total_rial']);
        $this->assertSame('18.00', $quote['karat']);
    }

    public function test_different_karat_uses_correct_equivalent_gold_basis(): void
    {
        $quote = (new GoldPricingService)->quote('1', '21', '100000000', '0', '0', '0');

        $this->assertSame('116666670', $quote['metal_base_rial']);
        $this->assertSame('1.166667', $quote['equivalent_750_weight_g']);
    }

    public function test_decimal_fee_matches_the_bot_calculator(): void
    {
        $quote = (new GoldPricingService)->quote('3', '18', '80000000', '12.5', '7', '10');

        $this->assertSame('240000000', $quote['metal_base_rial']);
        $this->assertSame('30000000', $quote['making_fee_rial']);
        $this->assertSame('18900000', $quote['seller_profit_rial']);
        $this->assertSame('4890000', $quote['vat_rial']);
        $this->assertSame('293790000', $quote['total_rial']);
    }

    public function test_zero_fee_still_calculates_profit_and_tax_on_profit(): void
    {
        $quote = (new GoldPricingService)->quote('3', '18', '80000000', '0', '7', '10');

        $this->assertSame('240000000', $quote['metal_base_rial']);
        $this->assertSame('0', $quote['making_fee_rial']);
        $this->assertSame('16800000', $quote['seller_profit_rial']);
        $this->assertSame('1680000', $quote['vat_rial']);
        $this->assertSame('258480000', $quote['total_rial']);
    }

    public function test_only_fee_and_profit_are_taxed(): void
    {
        $quote = (new GoldPricingService)->quote('2', '18', '100000000', '15', '7', '10');

        $this->assertSame('200000000', $quote['metal_base_rial']);
        $this->assertSame('30000000', $quote['making_fee_rial']);
        $this->assertSame('16100000', $quote['seller_profit_rial']);
        $this->assertSame('4610000', $quote['vat_rial']);
        $this->assertSame('250710000', $quote['total_rial']);
    }

    public function test_persian_decimal_digits_are_normalized(): void
    {
        $this->assertSame('0.750', GoldDecimalInput::normalize('۰٫۷۵۰'));
        $this->assertSame('15.5', GoldDecimalInput::normalize('۱۵٫۵'));
        $this->assertSame('8000000', GoldDecimalInput::normalize('۸,۰۰۰,۰۰۰'));
        $this->assertSame('3.42', GoldDecimalInput::normalize('٣٫٤٢'));
    }

    public function test_invalid_weight_precision_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Exact::weight('0.0000001');
    }

    public function test_scientific_notation_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Exact::tomanToRial('1e7');
    }

    public function test_karat_above_24_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Exact::karat('25');
    }

    public function test_negative_percent_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Exact::percent('-1');
    }
}
