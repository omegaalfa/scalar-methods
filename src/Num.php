<?php

declare(strict_types=1);

namespace Omegaalfa\ScalarMethods;

use Closure;

final class Num
{
    /** @codeCoverageIgnore */
    private function __construct()
    {
    }

    public static function isInt(int|float $value): bool
    {
        return is_int($value);
    }

    public static function isFloat(int|float $value): bool
    {
        return is_float($value);
    }

    public static function toString(int|float $value): string
    {
        return (string) $value;
    }

    public static function abs(int|float $value): int|float
    {
        return abs($value);
    }

    /** @return Closure(int|float): (int|float) */
    public static function minimum(int|float $minimum): Closure
    {
        return static fn (int|float $value): int|float => min($minimum, $value);
    }

    /** @return Closure(int|float): (int|float) */
    public static function maximum(int|float $maximum): Closure
    {
        return static fn (int|float $value): int|float => max($maximum, $value);
    }
}
