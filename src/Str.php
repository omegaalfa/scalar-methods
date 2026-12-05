<?php

declare(strict_types=1);

namespace Omegaalfa\ScalarMethods;

use Closure;

final class Str
{
    /** @codeCoverageIgnore */
    private function __construct()
    {
    }

    public static function trim(string $value, string $characters = " \t\n\r\0\x0B"): string
    {
        return trim($value, $characters);
    }

    public static function toLower(string $value): string
    {
        return strtolower($value);
    }

    public static function toUpper(string $value): string
    {
        return strtoupper($value);
    }

    public static function length(string $value): int
    {
        return strlen($value);
    }

    public static function isEmpty(string $value): bool
    {
        return $value === '';
    }

    public static function toLowerUnicode(string $value): string
    {
        // The no-mbstring branch is covered by the isolated `php -n` regression test.
        // PHPUnit cannot merge child-process Xdebug coverage into its Clover report.
        // @codeCoverageIgnoreStart
        if (!extension_loaded('mbstring')) {
            throw new \LogicException('Str::toLowerUnicode() requires ext-mbstring.');
        }
        // @codeCoverageIgnoreEnd

        self::assertValidUtf8($value);

        return mb_strtolower($value, 'UTF-8');
    }

    public static function toUpperUnicode(string $value): string
    {
        // @codeCoverageIgnoreStart
        if (!extension_loaded('mbstring')) {
            throw new \LogicException('Str::toUpperUnicode() requires ext-mbstring.');
        }
        // @codeCoverageIgnoreEnd

        self::assertValidUtf8($value);

        return mb_strtoupper($value, 'UTF-8');
    }

    public static function unicodeLength(string $value): int
    {
        // @codeCoverageIgnoreStart
        if (!extension_loaded('mbstring')) {
            throw new \LogicException('Str::unicodeLength() requires ext-mbstring.');
        }
        // @codeCoverageIgnoreEnd

        self::assertValidUtf8($value);

        return mb_strlen($value, 'UTF-8');
    }

    private static function assertValidUtf8(string $value): void
    {
        if (!mb_check_encoding($value, 'UTF-8')) {
            throw new \InvalidArgumentException('The string must contain valid UTF-8.');
        }
    }

    /** @return Closure(string): bool */
    public static function contains(string $needle): Closure
    {
        return static fn (string $value): bool => str_contains($value, $needle);
    }

    /** @return Closure(string): bool */
    public static function startsWith(string $prefix): Closure
    {
        return static fn (string $value): bool => str_starts_with($value, $prefix);
    }

    /** @return Closure(string): bool */
    public static function endsWith(string $suffix): Closure
    {
        return static fn (string $value): bool => str_ends_with($value, $suffix);
    }

    /**
     * @param string|array<string> $search
     * @param string|array<string> $replacement
     * @return Closure(string): string
     */
    public static function replace(string|array $search, string|array $replacement): Closure
    {
        return static fn (string $value): string => str_replace($search, $replacement, $value);
    }

    /** @return Closure(string): string */
    public static function append(string $suffix): Closure
    {
        return static fn (string $value): string => $value . $suffix;
    }

    /** @return Closure(string): string */
    public static function prepend(string $prefix): Closure
    {
        return static fn (string $value): string => $prefix . $value;
    }

    /** @return Closure(string): string */
    public static function repeat(int $times): Closure
    {
        if ($times < 0) {
            throw new \ValueError('Repeat count must not be negative.');
        }

        return static fn (string $value): string => str_repeat($value, $times);
    }

    /** @return Closure(string): string */
    public static function removePrefix(string $prefix): Closure
    {
        return static fn (string $value): string => str_starts_with($value, $prefix)
            ? substr($value, strlen($prefix))
            : $value;
    }

    /** @return Closure(string): string */
    public static function removeSuffix(string $suffix): Closure
    {
        return static fn (string $value): string => $suffix !== '' && str_ends_with($value, $suffix)
            ? substr($value, 0, -strlen($suffix))
            : $value;
    }

    /** @return Closure(string): string */
    public static function substring(int $start, ?int $length = null): Closure
    {
        return static fn (string $value): string => $length === null
            ? substr($value, $start)
            : substr($value, $start, $length);
    }

    /** @return Closure(string): list<string> */
    public static function split(string $separator, ?int $limit = null): Closure
    {
        if ($separator === '') {
            throw new \ValueError('The separator must not be empty.');
        }

        return static fn (string $value): array => $limit === null
            ? explode($separator, $value)
            : explode($separator, $value, $limit);
    }

    /** @return Closure(string): string */
    public static function pad(int $length, string $pad = ' ', int $type = STR_PAD_RIGHT): Closure
    {
        return static fn (string $value): string => str_pad($value, $length, $pad, $type);
    }
}
