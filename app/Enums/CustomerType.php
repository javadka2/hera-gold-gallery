<?php

namespace App\Enums;

use ValueError;

enum CustomerType: int
{
    case INDIVIDUAL = 1;
    case LEGAL_ENTITY = 2;
    case CIVIL_PARTNERSHIP = 3;
    case FOREIGN_NATIONAL = 4;

    public function label(): string
    {
        return match ($this) {
            self::INDIVIDUAL => __('Individual'),
            self::LEGAL_ENTITY => __('Legal Entity'),
            self::CIVIL_PARTNERSHIP => __('Civil Partnership'),
            self::FOREIGN_NATIONAL => __('Foreign National'),
        };
    }

    public function valueName(): string
    {
        return match ($this) {
            self::INDIVIDUAL => 'individual',
            self::LEGAL_ENTITY => 'legal_entity',
            self::CIVIL_PARTNERSHIP => 'civil_partnership',
            self::FOREIGN_NATIONAL => 'foreign_national',
        };
    }

    public static function options(): array
    {
        return array_reduce(self::cases(), function ($carry, $case) {
            $carry[$case->valueName()] = $case->label();

            return $carry;
        }, []);
    }

    public static function valueNames(): array
    {
        return array_map(fn (self $case) => $case->valueName(), self::cases());
    }

    public static function fromName(self|int|string $value): self
    {
        return self::tryFromName($value) ?? throw new ValueError(sprintf('"%s" is not a valid %s', (string) $value, self::class));
    }

    public static function tryFromName(self|int|string|null $value): ?self
    {
        if ($value instanceof self) {
            return $value;
        }

        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            return self::tryFrom((int) $value);
        }

        foreach (self::cases() as $case) {
            if ($case->valueName() === $value || $case->name === $value) {
                return $case;
            }
        }

        return null;
    }
}
