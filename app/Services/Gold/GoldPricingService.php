<?php

namespace App\Services\Gold;

use App\Domain\Gold\Exact;
use Brick\Math\RoundingMode;

/** Gold-shop sale formula mirrored from the approved Telegram bot calculator. */
final class GoldPricingService
{
    /** @return array<string, string> immutable numeric snapshot, all money in rials */
    public function quote(
        string $netWeightG,
        string $karat,
        string $ratePerGram18KRial,
        string $makingFeePercent,
        string $sellerProfitPercent,
        string $taxPercent
    ): array {
        $weight = Exact::weight($netWeightG);
        $karatValue = Exact::karat($karat);
        $fineness = Exact::karatToFineness($karatValue);
        $rate = Exact::rial($ratePerGram18KRial, false);
        $feePercent = Exact::percent($makingFeePercent);
        $profitPercent = Exact::percent($sellerProfitPercent);
        $tax = Exact::percent($taxPercent);

        $metalRaw = Exact::number($weight)
            ->multipliedBy($rate)
            ->multipliedBy($karatValue)
            ->dividedBy('18', 12, RoundingMode::HALF_UP);
        $feeRaw = $metalRaw->multipliedBy($feePercent)
            ->dividedBy('100', 12, RoundingMode::HALF_UP);
        $profitRaw = $metalRaw->plus($feeRaw)->multipliedBy($profitPercent)
            ->dividedBy('100', 12, RoundingMode::HALF_UP);
        $taxableRaw = $feeRaw->plus($profitRaw);
        $taxRaw = $taxableRaw->multipliedBy($tax)
            ->dividedBy('100', 12, RoundingMode::HALF_UP);

        // The bot rounds components and final price to whole tomans. HERA stores
        // those amounts as rials (multiples of 10) to keep accounting consistent.
        $metal = Exact::roundTomanRial($metalRaw);
        $making = Exact::roundTomanRial($feeRaw);
        $profit = Exact::roundTomanRial($profitRaw);
        $taxable = Exact::roundTomanRial($taxableRaw);
        $vat = Exact::roundTomanRial($taxRaw);
        $total = Exact::roundTomanRial($metalRaw->plus($feeRaw)->plus($profitRaw)->plus($taxRaw));
        $roundingAdjustment = (string) Exact::number($total)
            ->minus(Exact::number($metal))
            ->minus(Exact::number($making))
            ->minus(Exact::number($profit))
            ->minus(Exact::number($vat));

        return [
            'net_weight_g' => $weight,
            'karat' => $karatValue,
            'fineness_per_mille' => $fineness,
            'equivalent_750_weight_g' => Exact::equivalent750($weight, $fineness),
            'rate_per_gram_750_rial' => $rate,
            'metal_base_rial' => $metal,
            'making_fee_percent' => $feePercent,
            'making_fee_rial' => $making,
            'seller_profit_percent' => $profitPercent,
            'seller_profit_rial' => $profit,
            'taxable_base_rial' => $taxable,
            'tax_percent' => $tax,
            'vat_rial' => $vat,
            'rounding_adjustment_rial' => $roundingAdjustment,
            'total_rial' => $total,
        ];
    }
}
