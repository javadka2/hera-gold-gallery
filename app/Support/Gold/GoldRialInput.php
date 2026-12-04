<?php

namespace App\Support\Gold;

/**
 * Accept Persian/Arabic digits and correctly grouped thousands separators.
 * Preserve malformed input so the existing strict validation rejects it.
 * This class does not round or calculate any amount.
 */
final class GoldRialInput
{
    public static function normalize(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $normalized = strtr(trim($value), [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        if (preg_match('/^[0-9]+$/D', $normalized) === 1) {
            return $normalized;
        }

        if (preg_match('/^[0-9]{1,3}(?:[,٬][0-9]{3})+$/uD', $normalized) === 1) {
            return str_replace([',', '٬'], '', $normalized);
        }

        return $value;
    }
}
