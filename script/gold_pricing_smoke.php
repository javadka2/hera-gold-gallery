<?php

/**
 * No database or PHPUnit required. Run: php script/gold_pricing_smoke.php
 * This is a smoke suite for domain formulas only; NOT an integration test.
 */

require dirname(__DIR__).'/vendor/autoload.php';

use App\Domain\Gold\Exact;
use App\Services\Gold\GoldPricingService;

$pricing = new GoldPricingService;
$passed = 0;
$failed = 0;

function sameValue(string $case, string $actual, string $expected): void
{
    global $passed, $failed;
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL {$case}: expected {$expected}, got {$actual}\n");
        $failed++;
    } else {
        echo "PASS {$case}\n";
        $passed++;
    }
}

function throws(string $case, callable $action): void
{
    global $passed, $failed;
    try {
        $action();
        fwrite(STDERR, "FAIL {$case}: exception expected\n");
        $failed++;
    } catch (\InvalidArgumentException|\DomainException $e) {
        echo "PASS {$case}\n";
        $passed++;
    }
}

sameValue('T-01 weight 1.235', Exact::weight('1.235'), '1.235000');
sameValue('T-01 one soot', Exact::weight('0.001'), '0.001000');
sameValue('T-03 750 purity', Exact::equivalent750('1.235', '750'), '1.235000');
sameValue('T-03 705 purity', Exact::equivalent750('1', '705'), '0.940000');
sameValue('T-03 999 purity', Exact::equivalent750('1', '999'), '1.332000');
$sale = $pricing->quote('1.235', '750', '100000000', '5000000', '3000000', '0', '10');
sameValue('T-04 exempt metal', $sale['metal_base_rial'], '123500000');
sameValue('T-04 taxable base', $sale['taxable_base_rial'], '8000000');
sameValue('T-04 vat', $sale['vat_rial'], '800000');
sameValue('T-04 grand total', $sale['total_rial'], '132300000');
$zero = $pricing->quote('0.001','750','100000000','0','0','0','10');
sameValue('T-05 no fees vat=0', $zero['vat_rial'], '0');
sameValue('T-05 one soot base', $zero['metal_base_rial'], '100000');
$half = $pricing->quote('0.001','750','1','5','0','0','10');
sameValue('R-01 half-up rounding', $half['vat_rial'], '1');
throws('reject extra precision', fn () => Exact::weight('1.0000001'));
throws('reject negative weight', fn () => Exact::weight('-0.001'));
throws('reject scientific notation', fn () => Exact::rial('1e5'));
throws('reject float origin', fn () => Exact::number('INF'));
throws('reject out of range fineness', fn () => Exact::fineness('1000.01'));
throws('reject negative fee', fn () => $pricing->quote('1','750','10000000','-1','0','0','10'));
throws('block stones', fn () => $pricing->validatePlainPiece('0.020'));

printf("\nGold exact pricing smoke suite: %d passed, %d failed\n", $passed, $failed);
exit($failed ? 1 : 0);
