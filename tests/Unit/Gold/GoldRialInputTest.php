<?php

namespace Tests\Unit\Gold;

use App\Support\Gold\GoldRialInput;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GoldRialInputTest extends TestCase
{
    public static function validAmounts(): array
    {
        return [
            'ascii' => ['500000000', '500000000'],
            'persian' => ['۵۰۰۰۰۰۰۰۰', '500000000'],
            'arabic' => ['٥٠٠٠٠٠٠٠٠', '500000000'],
            'english grouped' => ['500,000,000', '500000000'],
            'persian grouped' => ['۵۰۰٬۰۰۰٬۰۰۰', '500000000'],
            'mixed grouped' => ['۵۰۰,۰۰۰,۰۰۰', '500000000'],
            'zero' => ['۰', '0'],
            'whitespace' => ['  ۱۲۳  ', '123'],
        ];
    }

    #[DataProvider('validAmounts')]
    public function test_valid_numerals_become_plain_ascii_integers(string $input, string $expected): void
    {
        self::assertSame($expected, GoldRialInput::normalize($input));
    }

    public static function invalidAmounts(): array
    {
        return [
            'bad grouping' => ['12,34'],
            'decimal' => ['12.50'],
            'negative' => ['-100'],
            'scientific' => ['1e6'],
            'currency suffix' => ['100 ریال'],
            'inner space' => ['100 000'],
            'decimal comma ambiguity' => ['1,2'],
            'double separator' => ['1,,000'],
        ];
    }

    #[DataProvider('invalidAmounts')]
    public function test_ambiguous_values_are_not_silently_changed(string $input): void
    {
        self::assertSame($input, GoldRialInput::normalize($input));
    }
}
