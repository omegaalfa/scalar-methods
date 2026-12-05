<?php

declare(strict_types=1);

namespace Omegaalfa\ScalarMethods;

use Closure;

final class Arr
{
    /** @codeCoverageIgnore */
    private function __construct()
    {
    }

    /** @param array<array-key, mixed> $value */
    public static function count(array $value): int
    {
        return count($value);
    }

    /** @param array<array-key, mixed> $value */
    public static function isEmpty(array $value): bool
    {
        return $value === [];
    }

    /** @param array<array-key, mixed> $value */
    public static function isList(array $value): bool
    {
        return array_is_list($value);
    }

    /**
     * @template TValue
     * @param array<array-key, TValue> $value
     * @return TValue|null
     */
    public static function first(array $value): mixed
    {
        return array_first($value);
    }

    /**
     * @template TValue
     * @param array<array-key, TValue> $value
     * @return TValue|null
     */
    public static function last(array $value): mixed
    {
        return array_last($value);
    }

    /** @return Closure(array<array-key, mixed>): bool */
    public static function contains(mixed $needle): Closure
    {
        return static fn (array $value): bool => in_array($needle, $value, true);
    }

    /** @return Closure(array<array-key, mixed>): bool */
    public static function hasKey(int|string $key): Closure
    {
        return static fn (array $value): bool => array_key_exists($key, $value);
    }

    /**
     * @template TValue
     * @param callable(TValue): bool $predicate
     * @return Closure(array<array-key, TValue>): (TValue|null)
     */
    public static function find(callable $predicate): Closure
    {
        return static function (array $value) use ($predicate): mixed {
            foreach ($value as $item) {
                $result = $predicate($item);

                if (!is_bool($result)) {
                    throw new \TypeError('Arr::find() predicate must return bool.');
                }

                if ($result) {
                    return $item;
                }
            }

            return null;
        };
    }

    /**
     * @template TValue
     * @param callable(TValue): bool $predicate
     * @return Closure(array<array-key, TValue>): (int|string|null)
     */
    public static function findKey(callable $predicate): Closure
    {
        return static function (array $value) use ($predicate): int|string|null {
            foreach ($value as $key => $item) {
                $result = $predicate($item);

                if (!is_bool($result)) {
                    throw new \TypeError('Arr::findKey() predicate must return bool.');
                }

                if ($result) {
                    return $key;
                }
            }

            return null;
        };
    }

    /**
     * @template TValue
     * @param callable(TValue): bool $predicate
     * @return Closure(array<array-key, TValue>): bool
     */
    public static function any(callable $predicate): Closure
    {
        return static function (array $value) use ($predicate): bool {
            foreach ($value as $item) {
                $result = $predicate($item);

                if (!is_bool($result)) {
                    throw new \TypeError('Arr::any() predicate must return bool.');
                }

                if ($result) {
                    return true;
                }
            }

            return false;
        };
    }

    /**
     * @template TValue
     * @param callable(TValue): bool $predicate
     * @return Closure(array<array-key, TValue>): bool
     */
    public static function all(callable $predicate): Closure
    {
        return static function (array $value) use ($predicate): bool {
            foreach ($value as $item) {
                $result = $predicate($item);

                if (!is_bool($result)) {
                    throw new \TypeError('Arr::all() predicate must return bool.');
                }

                if (!$result) {
                    return false;
                }
            }

            return true;
        };
    }

    /**
     * @template TValue
     * @template TResult
     * @param callable(TValue): TResult $mapper
     * @return Closure(array<array-key, TValue>): array<array-key, TResult>
     */
    public static function map(callable $mapper): Closure
    {
        return static function (array $value) use ($mapper): array {
            $mapped = [];

            foreach ($value as $key => $item) {
                $mapped[$key] = $mapper($item);
            }

            return $mapped;
        };
    }

    /**
     * @template TValue
     * @param callable(TValue): bool $predicate
     * @return Closure(array<array-key, TValue>): array<array-key, TValue>
     */
    public static function filter(callable $predicate): Closure
    {
        return static function (array $value) use ($predicate): array {
            $filtered = [];

            foreach ($value as $key => $item) {
                $result = $predicate($item);

                if (!is_bool($result)) {
                    throw new \TypeError('Arr::filter() predicate must return bool.');
                }

                if ($result) {
                    $filtered[$key] = $item;
                }
            }

            return $filtered;
        };
    }

    /**
     * @template TValue
     * @template TAccumulator
     * @param callable(TAccumulator, TValue): TAccumulator $reducer
     * @param TAccumulator $initial
     * @return Closure(array<array-key, TValue>): TAccumulator
     */
    public static function reduce(callable $reducer, mixed $initial): Closure
    {
        return static function (array $value) use ($reducer, $initial): mixed {
            $accumulator = $initial;

            foreach ($value as $item) {
                $accumulator = $reducer($accumulator, $item);
            }

            return $accumulator;
        };
    }

    /**
     * @return Closure(array<array-key, mixed>): mixed
     */
    public static function get(int|string $key, mixed $default = null): Closure
    {
        return static fn (array $value): mixed => array_key_exists($key, $value)
            ? $value[$key]
            : $default;
    }

    /**
     * @param array<array-key, mixed> $value
     * @return list<mixed>
     */
    public static function values(array $value): array
    {
        return array_values($value);
    }

    /**
     * @param array<array-key, mixed> $value
     * @return list<array-key>
     */
    public static function keys(array $value): array
    {
        return array_keys($value);
    }

    /** @return Closure(array<array-key, mixed>): string */
    public static function join(string $separator = ''): Closure
    {
        /** @phpstan-ignore argument.type (PHP runtime accepts native scalar coercion in implode arrays) */
        $join = static fn (array $value): string => implode($separator, $value);

        return $join;
    }

    /** @return Closure(array<array-key, mixed>): array<array-key, mixed> */
    public static function prepend(mixed $item): Closure
    {
        return static fn (array $value): array => [$item, ...$value];
    }

    /** @return Closure(array<array-key, mixed>): array<array-key, mixed> */
    public static function append(mixed $item): Closure
    {
        return static fn (array $value): array => [...$value, $item];
    }

    /** @return Closure(array<array-key, mixed>): array<array-key, mixed> */
    public static function slice(int $offset, ?int $length = null, bool $preserveKeys = false): Closure
    {
        return static fn (array $value): array => $length === null
            ? array_slice($value, $offset, null, $preserveKeys)
            : array_slice($value, $offset, $length, $preserveKeys);
    }

    /** @return Closure(array<array-key, mixed>): array<array-key, mixed> */
    public static function reverse(bool $preserveKeys = false): Closure
    {
        return static fn (array $value): array => array_reverse($value, $preserveKeys);
    }
}
