<?php

declare(strict_types=1);

namespace Omegaalfa\ScalarMethods;

use Closure;

final class Bools
{
    /** @codeCoverageIgnore */
    private function __construct()
    {
    }

    public static function not(bool $value): bool
    {
        return !$value;
    }

    /** @return Closure(bool): bool */
    public static function andWith(bool $other): Closure
    {
        return static fn (bool $value): bool => $value && $other;
    }

    /** @return Closure(bool): bool */
    public static function orWith(bool $other): Closure
    {
        return static fn (bool $value): bool => $value || $other;
    }

    /** @return Closure(bool): bool */
    public static function xorWith(bool $other): Closure
    {
        return static fn (bool $value): bool => $value xor $other;
    }

    public static function toInt(bool $value): int
    {
        return (int) $value;
    }

    public static function toString(bool $value): string
    {
        return $value ? 'true' : 'false';
    }
}
