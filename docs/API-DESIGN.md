# API design

This document is the contract for `omegaalfa/scalar-methods`. It explains how
the API is shaped, how values move through a pipeline, and where PHP's native
semantics are intentionally preserved.

The library is not an object wrapper around scalar values. It is a collection
of final, stateless classes whose methods either transform a receiver directly
or return a typed unary `Closure` that can receive the receiver later.

## Contents

- [Design goals](#design-goals)
- [The API grammar](#the-api-grammar)
- [Calling conventions](#calling-conventions)
- [Public catalogue](#public-catalogue)
- [Types, errors, and edge cases](#types-errors-and-edge-cases)
- [Unicode](#unicode)
- [PFA and future scalar methods](#pfa-and-future-scalar-methods)
- [Compatibility checklist](#compatibility-checklist)

## Design goals

### One vocabulary for native values

The API gives strings, arrays, numbers, integers, floats, and booleans a
consistent set of names without changing their PHP types.

### Receiver-first composition

The value being transformed is always the first logical value. Options are
provided before it and become captured by the returned closure.

### Explicit semantics

Byte-oriented strings and Unicode strings are different contracts. Numeric
overflow, floating-point special values, array keys, and exceptional cases are
documented instead of hidden behind convenience behavior.

### Small surface area

The library does not mirror every function in the PHP standard library. An
operation belongs here when it improves composition, establishes a useful
cross-family convention, or clarifies an inconsistent native API.

## The API grammar

| Category | Shape | Examples |
| --- | --- | --- |
| Unary conversion | `to<Type>(receiver): Type` | `Ints::toFloat`, `Bools::toInt` |
| Unary predicate | `is<Type>(receiver): bool` | `Floats::isNaN`, `Num::isFloat` |
| Configured predicate | `predicate(options...): Closure(receiver): bool` | `Str::contains`, `Arr::contains` |
| Transformation | `operation(options...): Closure(receiver): result` | `Str::replace`, `Arr::slice` |
| Aggregation | `operation(receiver): result` | `Arr::count`, `Str::length` |
| Numeric comparison/bound | `comparison(options...): Closure(number): number` | `Num::minimum`, `Num::maximum`, `Ints::clamp` |
| Access | `operation(receiver): value` | `Arr::first`, `Arr::last` |

The method name describes the operation. The pipe supplies the receiver:

```php
$output = $input
    |> Str::trim(...)
    |> Str::replace(' ', '-')
    |> Str::toLower(...);
```

The equivalent direct-call form is useful on PHP code paths that do not use a
pipe:

```php
$output = Str::toLower(Str::replace(' ', '-')(Str::trim($input)));
```

## Calling conventions

### Unary operations

Unary methods are directly usable as first-class callables:

```php
$upper = array_map(Str::toUpper(...), ['one', 'two']);
$count = Arr::count(['a', 'b']);
```

### Configured operations

Configured methods capture their options and return a `Closure`:

```php
$slug = Str::replace(' ', '-')('hello world');
$hasError = Str::contains('error')($message);
$hasKey = Arr::contains('id')($values);
```

The closure is unary even when the underlying PHP function accepts its subject
in another argument position. This is the main normalization performed by the
library.

Create configured closures outside hot loops and reuse them when the options do
not change:

```php
$replaceSpaces = Str::replace(' ', '-');

foreach ($values as $value) {
    $normalized[] = $replaceSpaces($value);
}
```

Each configured call creates a native PHP `Closure` that captures its options.
There is no global cache by design: caching would introduce state, lifetime
coupling, and an API-visible policy that is not required by the contract.

### External callables

Pipelines can freely mix library methods with native and application callables:

```php
$result = $input
    |> Str::trim(...)
    |> static fn (string $value): string => preg_replace('/\\s+/', ' ', $value) ?? $value
    |> Str::toLower(...);
```

No adapter object or global registration is required.

## Public catalogue

The signatures below describe the public PHP methods. Configured methods return
`Closure`; their callable signatures are included where they carry important
type information.

### `Str`

| Method | Signature | Semantics |
| --- | --- | --- |
| `trim` | `trim(string $value, string $characters = ...): string` | Native byte-oriented trimming |
| `toLower` | `toLower(string $value): string` | Native byte-oriented lowercase |
| `toUpper` | `toUpper(string $value): string` | Native byte-oriented uppercase |
| `length` | `length(string $value): int` | Byte length |
| `isEmpty` | `isEmpty(string $value): bool` | Exact empty-string check |
| `toLowerUnicode` | `toLowerUnicode(string $value): string` | UTF-8 lowercase; requires `mbstring` |
| `toUpperUnicode` | `toUpperUnicode(string $value): string` | UTF-8 uppercase; requires `mbstring` |
| `unicodeLength` | `unicodeLength(string $value): int` | UTF-8 character length; requires `mbstring` |
| `contains` | `contains(string $needle): Closure(string): bool` | Strict substring search |
| `startsWith` | `startsWith(string $prefix): Closure(string): bool` | Prefix check |
| `endsWith` | `endsWith(string $suffix): Closure(string): bool` | Suffix check |
| `replace` | `replace(string\|array $search, string\|array $replacement): Closure(string): string` | Native `str_replace` semantics |
| `append` | `append(string $suffix): Closure(string): string` | Adds a suffix |
| `prepend` | `prepend(string $prefix): Closure(string): string` | Adds a prefix |
| `repeat` | `repeat(int $times): Closure(string): string` | Native `str_repeat`; negative configuration throws `ValueError` |
| `removePrefix` | `removePrefix(string $prefix): Closure(string): string` | Removes a matching byte prefix; empty or absent prefix is a no-op |
| `removeSuffix` | `removeSuffix(string $suffix): Closure(string): string` | Removes a matching byte suffix; empty or absent suffix is a no-op |
| `substring` | `substring(int $start, ?int $length = null): Closure(string): string` | Native `substr` semantics |
| `split` | `split(string $separator, ?int $limit = null): Closure(string): list<string>` | `explode`; empty separator throws `ValueError` |
| `pad` | `pad(int $length, string $pad = ' ', int $type = STR_PAD_RIGHT): Closure(string): string` | Native `str_pad` semantics |

### `Arr`

`Arr::first()` and `Arr::last()` are generic over the element type in PHPDoc:
`array<array-key, TValue>` in, `TValue|null` out. They delegate directly to
PHP 8.5's `array_first()` and `array_last()`.

| Method | Signature | Semantics |
| --- | --- | --- |
| `count` | `count(array $value): int` | Native element count |
| `isEmpty` | `isEmpty(array $value): bool` | Exact empty-array check |
| `isList` | `isList(array $value): bool` | Native `array_is_list` semantics |
| `first` | `first(array $value): mixed` | Native `array_first`; first value or `null` |
| `last` | `last(array $value): mixed` | Native `array_last`; last value or `null` |
| `contains` | `contains(mixed $needle): Closure(array): bool` | Strict `in_array` comparison |
| `hasKey` | `hasKey(int\|string $key): Closure(array): bool` | Native `array_key_exists`; present `null` is distinct from absence |
| `find` | `find(callable(TValue): bool $predicate): Closure(array<TKey, TValue>): TValue\|null` | Returns the first matching value; predicate receives only the value and short-circuits |
| `findKey` | `findKey(callable(TValue): bool $predicate): Closure(array<TKey, TValue>): TKey\|null` | Returns the first matching key; preserves key type and short-circuits |
| `any` | `any(callable(TValue): bool $predicate): Closure(array<TKey, TValue>): bool` | Returns `true` on the first match; empty arrays return `false` |
| `all` | `all(callable(TValue): bool $predicate): Closure(array<TKey, TValue>): bool` | Returns `false` on the first failure; empty arrays return `true` |
| `map` | `map(callable $mapper): Closure(array): array` | Maps values only and preserves every key |
| `filter` | `filter(callable $predicate): Closure(array): array` | Tests values only, requires a boolean result, and preserves every retained key |
| `reduce` | `reduce(callable $reducer, mixed $initial): Closure(array): mixed` | Folds values from a mandatory initial accumulator |
| `get` | `get(int\|string $key, mixed $default = null): Closure(array): mixed` | Returns an existing value, including `null`, or the default for an absent key |
| `join` | `join(string $separator = ''): Closure(array): string` | Native `implode` semantics |
| `values` | `values(array $value): list<mixed>` | Reindexes values using `array_values` |
| `keys` | `keys(array $value): list<array-key>` | Returns keys using `array_keys` |
| `prepend` | `prepend(mixed $item): Closure(array): array` | Prepends using array unpack semantics |
| `append` | `append(mixed $item): Closure(array): array` | Appends using array unpack semantics |
| `slice` | `slice(int $offset, ?int $length = null, bool $preserveKeys = false): Closure(array): array` | Native `array_slice` semantics |
| `reverse` | `reverse(bool $preserveKeys = false): Closure(array): array` | Native `array_reverse` semantics |

`map()`, `filter()`, and `reduce()` expose PHPDoc templates for the value,
mapped value, and accumulator types. `map()` and `filter()` return arrays whose
key category is `array-key`; the runtime preserves the exact keys, including
sparse numeric keys. `get()` returns `mixed` because its receiver array is
provided only after the configured closure is created, so PHPStan cannot infer
the receiver's element type at configuration time.

`find()`, `findKey()`, `any()`, and `all()` use explicit loops rather than
`array_filter()` or `array_reduce()`. This keeps the callback value-only,
rejects non-boolean predicate results instead of applying PHP truthiness, and
guarantees short-circuiting for the first decisive element. Native adapters
were compared during design, but their callback/key and coercion behavior does
not match this contract without an additional wrapper.
`find()` returning `null` is intentionally ambiguous when a matching element
itself is `null`; use `findKey()` when presence must be distinguished from the
returned value.

### `Ints`

| Method | Signature | Semantics |
| --- | --- | --- |
| `abs` | `abs(int $value): int\|float` | Absolute value; `PHP_INT_MIN` promotes |
| `negate` | `negate(int $value): int\|float` | Unary negation; minimum integer promotes |
| `increment` | `increment(int $value): int\|float` | Adds one; maximum integer promotes |
| `decrement` | `decrement(int $value): int\|float` | Subtracts one; minimum integer promotes |
| `isEven` | `isEven(int $value): bool` | Parity check |
| `isOdd` | `isOdd(int $value): bool` | Parity check |
| `isZero` | `isZero(int $value): bool` | Exact zero check |
| `toFloat` | `toFloat(int $value): float` | Native cast |
| `add` | `add(int\|float $amount): Closure(int): (int\|float)` | Addition |
| `subtract` | `subtract(int\|float $amount): Closure(int): (int\|float)` | Subtraction |
| `multiply` | `multiply(int\|float $factor): Closure(int): (int\|float)` | Multiplication |
| `divide` | `divide(int\|float $divisor): Closure(int): (int\|float)` | Division; zero throws |
| `modulo` | `modulo(int $divisor): Closure(int): int` | Integer remainder; zero throws |
| `clamp` | `clamp(int $min, int $max): Closure(int): int` | Inclusive bounds |

### `Floats`

| Method | Signature | Semantics |
| --- | --- | --- |
| `abs` | `abs(float $value): float` | Absolute value |
| `negate` | `negate(float $value): float` | Unary negation |
| `isFinite` | `isFinite(float $value): bool` | Rejects `INF` and `-INF` |
| `isNaN` | `isNaN(float $value): bool` | Detects `NAN` |
| `isInfinite` | `isInfinite(float $value): bool` | Detects `INF` and `-INF` |
| `toInt` | `toInt(float $value): int` | Truncates finite representable values; throws `RangeException` for `NaN`, infinities, and values outside the platform int range |
| `add`, `subtract`, `multiply` | numeric option: `Closure(float): float` | Native floating-point arithmetic |
| `divide` | `divide(float $divisor): Closure(float): float` | Zero throws `DivisionByZeroError` |
| `clamp` | `clamp(float $min, float $max): Closure(float): float` | Inclusive bounds |
| `round` | `round(int $precision = 0, RoundingMode $mode = RoundingMode::HalfAwayFromZero): Closure(float): float` | Native `round` using the PHP 8.4+ `RoundingMode` enum |

### `Num`

| Method | Signature | Semantics |
| --- | --- | --- |
| `isInt` | `isInt(int\|float $value): bool` | Runtime integer check |
| `isFloat` | `isFloat(int\|float $value): bool` | Runtime float check |
| `toString` | `toString(int\|float $value): string` | Native string cast |
| `abs` | `abs(int\|float $value): int\|float` | Numeric absolute value |
| `minimum` | `minimum(int\|float $minimum): Closure(int\|float): (int\|float)` | Pairwise minimum; propagates `NaN` from either operand and returns `-0.0` when both operands are zero |
| `maximum` | `maximum(int\|float $maximum): Closure(int\|float): (int\|float)` | Pairwise maximum; propagates `NaN` from either operand and returns `0.0` when both operands are zero |

`Num::minimum()` and `maximum()` preserve the captured operand as the first
operand for equal non-zero values. Consequently, an equal captured `int` and
receiver `float` returns an `int`, while an equal captured `float` and receiver
`int` returns a `float`. This is the documented native tie behavior; zero ties
are the explicit signed-zero policy above.

`Ints` means an integer receiver, not an integer-only result domain. Its
arithmetic configuration accepts `int|float` and follows PHP promotion, so
division, fractional factors, overflow, `NaN`, and infinity can produce a
`float`. Use `Ints::modulo()` and `Ints::clamp()` when an integer result is part
of the contract.

### `Bools`

| Method | Signature | Semantics |
| --- | --- | --- |
| `not` | `not(bool $value): bool` | Logical negation |
| `andWith` | `andWith(bool $other): Closure(bool): bool` | Logical AND with captured operand |
| `orWith` | `orWith(bool $other): Closure(bool): bool` | Logical OR with captured operand |
| `xorWith` | `xorWith(bool $other): Closure(bool): bool` | Logical XOR with captured operand |
| `toInt` | `toInt(bool $value): int` | `false` → `0`, `true` → `1` |
| `toString` | `toString(bool $value): string` | Returns `'false'` or `'true'` |

## Types, errors, and edge cases

### Native values

Methods return strings, arrays, integers, floats, booleans, `null`, or
`Closure`. No proxy or scalar object is introduced.

### Numeric behavior

- PHP integer overflow promotes to `float`; the API exposes that as `int|float`.
- Floating-point values may be `NAN`, `INF`, or `-INF`.
- `Floats::clamp()` preserves a `NAN` receiver, rejects `NAN` bounds, and accepts
  ordered infinite bounds.
- Decimal equality should be tested with an appropriate tolerance.
- Division and modulo by zero throw `DivisionByZeroError`.
- A clamp whose minimum exceeds its maximum throws `InvalidArgumentException`.
- Equal minimum and maximum values are valid and produce a single-point range.

### Arrays

- Empty `first()` and `last()` return `null`.
- `contains()` compares strictly, so `2` and `'2'` are different.
- `map()`, `filter()`, and `reduce()` invoke callbacks with values only; array
  keys are never passed to callbacks. The explicit loops preserve the
  `strict_types` behavior and exception propagation of a direct callback call.
- `filter()` throws `TypeError` when its predicate returns a non-boolean value;
  it does not silently apply PHP truthiness.
- `find()` and `findKey()` return the first match and short-circuit; `any()`
  and `all()` short-circuit with `false` and `true` identities for empty arrays.
- `map()` and `filter()` preserve string, numeric, and sparse keys. `reduce()`
  ignores keys and starts with the required initial accumulator, including for
  empty arrays.
- `get()` uses `array_key_exists()`: a present key whose value is `null` is not
  replaced by the default.
- Associative and numeric keys follow PHP's native unpack, slicing, and reverse
  rules. `preserveKeys` is never inferred or changed.
- `first()` reads the first key without moving the array's internal pointer.

### Strings

- Byte methods use PHP's native byte-oriented functions.
- `split('')` throws `ValueError`, matching the invalid native operation.
- Replacement accepts string or array forms supported by `str_replace`.

## Unicode

Unicode behavior is never selected silently by an installed polyfill. The
Unicode methods require the native `mbstring` extension:

```php
if (!extension_loaded('mbstring')) {
    throw new LogicException('Unicode operations require ext-mbstring.');
}
```

This explicit boundary keeps byte and UTF-8 behavior predictable across CLI,
FPM, test, and deployment environments.

Unicode methods also reject invalid UTF-8 with `InvalidArgumentException`. Byte
methods do not validate or reinterpret the input.

## PFA and future scalar methods

PHP 8.6 PFA can delay arguments to native or user-defined callables. It does
not replace this package's vocabulary or normalize the standard library's
historical conventions.

The scalar extension-method RFC describes a possible language mechanism but
does not define a standard method set. This API deliberately remains ordinary
userland PHP so a future native implementation could adopt its contracts
without requiring wrapper objects today.

## Compatibility checklist

When adding a method, verify:

- Is the receiver position clear and consistent?
- Is the name semantic rather than a redundant alias?
- Is the operation unary or configured, and does that choice match its family?
- Does the return type preserve the native PHP value category?
- Are Unicode, precision, overflow, key, and empty-value semantics explicit?
- Does the method compose with native and user-defined callables?
- Is there a focused test for the normal path and meaningful edge cases?
- Does the benchmark need a corresponding semantic comparison?

The public API should grow only when the answer is clear and testable.
