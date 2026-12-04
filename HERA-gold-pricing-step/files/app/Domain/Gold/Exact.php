<?php

namespace App\Domain\Gold;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/**
 * Decimal-safe gold-domain conversions.
 * Weights are stored in grams, fineness in internal per-mille, karat is the
 * user-facing unit, and monetary values are stored in integer rials.
 */
final class Exact
{
    public static function number(string|int $value): BigDecimal
    {
        $input = (string) $value;
        if (! preg_match('/^-?(?:0|[1-9][0-9]*)(?:\.[0-9]+)?$/D', $input)) {
            throw new InvalidArgumentException('Invalid decimal number: use ASCII digits and a dot.');
        }

        return BigDecimal::of($input);
    }

    public static function weight(string|int $value, bool $allowZero = false): string
    {
        $number = self::number($value);
        if (($allowZero ? $number->isNegative() : ! $number->isGreaterThan(0))
            || $number->getScale() > 6 || $number->isGreaterThan('99999999999999')) {
            throw new InvalidArgumentException('Invalid weight, expected a positive gram value with at most six decimals.');
        }

        return (string) $number->toScale(6);
    }

    public static function rial(string|int $value, bool $allowZero = true): string
    {
        $number = self::number($value);
        if ((! $allowZero && ! $number->isGreaterThan(0)) || $number->isNegative()
            || $number->getScale() !== 0 || $number->isGreaterThan('99999999999999999999')) {
            throw new InvalidArgumentException('Invalid rial value; only nonnegative integer rials are accepted.');
        }

        return (string) $number->toScale(0);
    }

    public static function tomanToRial(string|int $value, bool $allowZero = true): string
    {
        $toman = self::rial($value, $allowZero);
        $rial = self::number($toman)->multipliedBy('10');
        if ($rial->isGreaterThan('99999999999999999999')) {
            throw new InvalidArgumentException('Toman amount is too large to store as rials.');
        }

        return (string) $rial->toScale(0);
    }

    public static function rialToToman(string|int $value): string
    {
        $input = (string) $value;
        if (! preg_match('/^-?(?:0|[1-9][0-9]*)$/D', $input)) {
            throw new InvalidArgumentException('Invalid rial value for toman conversion.');
        }

        return (string) self::number($input)->dividedBy('10', 0, RoundingMode::HALF_UP);
    }

    public static function fineness(string|int $value): string
    {
        $number = self::number($value);
        if (! $number->isGreaterThan(0) || $number->isGreaterThan(1000) || $number->getScale() > 2) {
            throw new InvalidArgumentException('Fineness must be greater than zero and at most 1000 per mille.');
        }

        return (string) $number->toScale(2);
    }

    public static function karat(string|int $value): string
    {
        $number = self::number($value);
        if (! $number->isGreaterThan(0) || $number->isGreaterThan(24) || $number->getScale() > 2) {
            throw new InvalidArgumentException('Karat must be greater than zero and at most 24, with up to two decimals.');
        }

        return (string) $number->toScale(2);
    }

    public static function karatToFineness(string|int $karat): string
    {
        return (string) self::number(self::karat($karat))
            ->multipliedBy('1000')
            ->dividedBy('24', 2, RoundingMode::HALF_UP);
    }

    public static function finenessToKarat(string|int $fineness): string
    {
        return (string) self::number(self::fineness($fineness))
            ->multipliedBy('24')
            ->dividedBy('1000', 2, RoundingMode::HALF_UP);
    }

    public static function percent(string|int $value): string
    {
        $number = self::number($value);
        if ($number->isNegative() || $number->isGreaterThan(100) || $number->getScale() > 2) {
            throw new InvalidArgumentException('Percentage must be between 0 and 100 with up to two decimals.');
        }

        return (string) $number->toScale(2);
    }

    public static function equivalent750(string $weight, string $fineness): string
    {
        return (string) self::number(self::weight($weight))
            ->multipliedBy(self::number(self::fineness($fineness)))
            ->dividedBy('750', 6, RoundingMode::HALF_UP);
    }

    public static function roundRial(BigDecimal $number): string
    {
        return (string) $number->toScale(0, RoundingMode::HALF_UP);
    }

    /** Round a rial amount to the nearest whole toman, then convert it back to rials. */
    public static function roundTomanRial(BigDecimal $rialAmount): string
    {
        return (string) $rialAmount
            ->dividedBy('10', 0, RoundingMode::HALF_UP)
            ->multipliedBy('10')
            ->toScale(0);
    }
}
