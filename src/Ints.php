<?php

declare(strict_types=1);

namespace Omegaalfa\ScalarMethods;

use Closure;

final class Ints
{
    /** @codeCoverageIgnore */
    private function __construct()
    {
    }

    public static function abs(int $value): int|float
    {
        return $value === PHP_INT_MIN ? (float) PHP_INT_MAX + 1 : abs($value);
    }

    public static function negate(int $value): int|float
    {
        return $value === PHP_INT_MIN ? (float) PHP_INT_MAX + 1 : -$value;
    }

    public static function increment(int $value): int|float
    {
        return $value === PHP_INT_MAX ? (float) PHP_INT_MAX + 1 : $value + 1;
    }

    public static function decrement(int $value): int|float
    {
        return $value === PHP_INT_MIN ? (float) PHP_INT_MIN - 1 : $value - 1;
    }

    public static function isEven(int $value): bool
    {
        return $value % 2 === 0;
    }

    public static function isOdd(int $value): bool
    {
        return $value % 2 !== 0;
    }

    public static function isZero(int $value): bool
    {
        return $value === 0;
    }

    public static function toFloat(int $value): float
    {
        return (float) $value;
    }

    /** @return Closure(int): (int|float) */
    public static function add(int|float $amount): Closure
    {
        return static fn (int $value): int|float => $value + $amount;
    }

    /** @return Closure(int): (int|float) */
    public static function subtract(int|float $amount): Closure
    {
        return static fn (int $value): int|float => $value - $amount;
    }

    /** @return Closure(int): (int|float) */
    public static function multiply(int|float $factor): Closure
    {
        return static fn (int $value): int|float => $value * $factor;
    }

    /** @return Closure(int): (int|float) */
    public static function divide(int|float $divisor): Closure
    {
        if ($divisor == 0) {
            throw new \DivisionByZeroError('Division by zero.');
        }

        return static fn (int $value): int|float => $value / $divisor;
    }

    /** @return Closure(int): int */
    public static function modulo(int $divisor): Closure
    {
        if ($divisor === 0) {
            throw new \DivisionByZeroError('Modulo by zero.');
        }

        return static fn (int $value): int => $value % $divisor;
    }

    /** @return Closure(int): int */
    public static function clamp(int $min, int $max): Closure
    {
        if ($min > $max) {
            throw new \InvalidArgumentException('The minimum must not exceed the maximum.');
        }

        return static fn (int $value): int => max($min, min($max, $value));
    }
}
