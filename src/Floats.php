<?php

declare(strict_types=1);

namespace Omegaalfa\ScalarMethods;

use Closure;
use RoundingMode;

final class Floats
{
    /** @codeCoverageIgnore */
    private function __construct()
    {
    }

    public static function abs(float $value): float
    {
        return abs($value);
    }

    public static function negate(float $value): float
    {
        return -$value;
    }

    public static function isFinite(float $value): bool
    {
        return is_finite($value);
    }

    public static function isNaN(float $value): bool
    {
        return is_nan($value);
    }

    public static function isInfinite(float $value): bool
    {
        return is_infinite($value);
    }

    public static function toInt(float $value): int
    {
        if (!is_finite($value) || $value < (float) PHP_INT_MIN) {
            throw new \RangeException('The float is not representable as an int.');
        }

        $floatMaxAsInteger = sprintf('%.0f', (float) PHP_INT_MAX);
        if ($floatMaxAsInteger !== (string) PHP_INT_MAX && $value >= (float) PHP_INT_MAX) {
            throw new \RangeException('The float is not representable as an int.');
        }

        if ($value > (float) PHP_INT_MAX) {
            throw new \RangeException('The float is not representable as an int.');
        }

        return (int) $value;
    }

    /** @return Closure(float): float */
    public static function add(float $amount): Closure
    {
        return static fn (float $value): float => $value + $amount;
    }

    /** @return Closure(float): float */
    public static function subtract(float $amount): Closure
    {
        return static fn (float $value): float => $value - $amount;
    }

    /** @return Closure(float): float */
    public static function multiply(float $factor): Closure
    {
        return static fn (float $value): float => $value * $factor;
    }

    /** @return Closure(float): float */
    public static function divide(float $divisor): Closure
    {
        if ($divisor == 0.0) {
            throw new \DivisionByZeroError('Division by zero.');
        }

        return static fn (float $value): float => $value / $divisor;
    }

    /** @return Closure(float): float */
    public static function clamp(float $min, float $max): Closure
    {
        if (is_nan($min) || is_nan($max)) {
            throw new \InvalidArgumentException('Clamp bounds must not be NaN.');
        }

        if ($min > $max) {
            throw new \InvalidArgumentException('The minimum must not exceed the maximum.');
        }

        return static fn (float $value): float => is_nan($value) ? NAN : max($min, min($max, $value));
    }

    /** @return Closure(float): float */
    public static function round(int $precision = 0, RoundingMode $mode = RoundingMode::HalfAwayFromZero): Closure
    {
        return static fn (float $value): float => round($value, $precision, $mode);
    }
}
