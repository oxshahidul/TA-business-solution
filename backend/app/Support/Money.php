<?php

namespace App\Support;

/**
 * Decimal-safe money helpers backed by bcmath. All values are strings with 4 decimals.
 */
class Money
{
    public const SCALE = 4;

    public static function normalize($value): string
    {
        return bcadd((string) $value, '0', self::SCALE);
    }

    public static function add(...$values): string
    {
        $result = '0';
        foreach ($values as $value) {
            $result = bcadd($result, (string) $value, self::SCALE);
        }

        return $result;
    }

    public static function sub($left, $right): string
    {
        return bcsub((string) $left, (string) $right, self::SCALE);
    }

    public static function mul($left, $right): string
    {
        return bcmul((string) $left, (string) $right, self::SCALE);
    }

    public static function div($left, $right): string
    {
        if (bccomp((string) $right, '0', self::SCALE) === 0) {
            return '0';
        }

        return bcdiv((string) $left, (string) $right, self::SCALE);
    }

    public static function equals($left, $right): bool
    {
        return bccomp((string) $left, (string) $right, self::SCALE) === 0;
    }

    public static function isZero($value): bool
    {
        return bccomp((string) $value, '0', self::SCALE) === 0;
    }

    public static function greaterThan($left, $right): bool
    {
        return bccomp((string) $left, (string) $right, self::SCALE) > 0;
    }

    public static function lessThan($left, $right): bool
    {
        return bccomp((string) $left, (string) $right, self::SCALE) < 0;
    }

    public static function round($value): string
    {
        return self::normalize($value);
    }
}
