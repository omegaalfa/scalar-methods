# API roadmap

This document is the expansion plan for `omegaalfa/scalar-methods`. It is a
design document, not an implementation promise. Methods become available only
after they are added to the source, covered by contract tests, and documented
in `docs/API-DESIGN.md`; the approved phases and array-search extension are
now complete.

The project models the vocabulary that scalar methods could provide in PHP:
native values remain native, the receiver is always the first logical value,
and the pipe is only the composition mechanism. The standard library,
Symfony String, Laravel's Stringable and Collections, JavaScript, Kotlin, and
Rust are reference points for naming and discoverability—not APIs to copy.

## Status and rules

- Current runtime requirement: PHP `^8.5`.
- Namespace: `Omegaalfa\ScalarMethods`.
- Runtime dependencies: none.
- Existing methods are not renamed by this roadmap.
- New configured operations return a unary `Closure` and capture options before
  receiving the value.
- Byte and Unicode operations remain explicitly separate. Installing an
  extension must never silently change an existing method's semantics.
- PHP's native promotion, exceptions, floating-point values, array-key rules,
  and coercion behavior remain the default unless a contract says otherwise.

## Current public catalogue

The authoritative contracts are in [`API-DESIGN.md`](API-DESIGN.md). The
catalogue below is an inventory of the current 80-method public surface.

| Family | Current methods |
| --- | --- |
| `Str` | `trim`, `toLower`, `toUpper`, `length`, `isEmpty`, `toLowerUnicode`, `toUpperUnicode`, `unicodeLength`, `contains`, `startsWith`, `endsWith`, `replace`, `append`, `prepend`, `repeat`, `removePrefix`, `removeSuffix`, `substring`, `split`, `pad` |
| `Arr` | `count`, `isEmpty`, `isList`, `first`, `last`, `contains`, `hasKey`, `find`, `findKey`, `any`, `all`, `map`, `filter`, `reduce`, `get`, `join`, `values`, `keys`, `prepend`, `append`, `slice`, `reverse` |
| `Ints` | `abs`, `negate`, `increment`, `decrement`, `isEven`, `isOdd`, `isZero`, `toFloat`, `add`, `subtract`, `multiply`, `divide`, `modulo`, `clamp` |
| `Floats` | `abs`, `negate`, `isFinite`, `isNaN`, `isInfinite`, `toInt`, `add`, `subtract`, `multiply`, `divide`, `clamp`, `round` |
| `Num` | `isInt`, `isFloat`, `toString`, `abs`, `minimum`, `maximum` |
| `Bools` | `not`, `andWith`, `orWith`, `xorWith`, `toInt`, `toString` |

### Current signatures

This condensed signature index makes the inventory auditable without
duplicating the behavioral explanations in `API-DESIGN.md`.

```text
Str
  trim(string, string = " \\t\\n\\r\\0\\x0B"): string
  toLower(string): string              toUpper(string): string
  length(string): int                   isEmpty(string): bool
  toLowerUnicode(string): string
  toUpperUnicode(string): string        unicodeLength(string): int
  contains(string): Closure(string): bool
  startsWith(string): Closure(string): bool
  endsWith(string): Closure(string): bool
  replace(string|array, string|array): Closure(string): string
  append(string): Closure(string): string
  prepend(string): Closure(string): string
  repeat(int): Closure(string): string
  removePrefix(string): Closure(string): string
  removeSuffix(string): Closure(string): string
  substring(int, ?int = null): Closure(string): string
  split(string, ?int = null): Closure(string): list<string>
  pad(int, string = ' ', int = STR_PAD_RIGHT): Closure(string): string

Arr
  count(array): int                     isEmpty(array): bool
  first(array): mixed                   last(array): mixed
  isList(array): bool                   contains(mixed): Closure(array): bool
  hasKey(int|string): Closure(array): bool
  find(callable): Closure(array): mixed  findKey(callable): Closure(array): int|string|null
  any(callable): Closure(array): bool    all(callable): Closure(array): bool
  map(callable): Closure(array): array
  filter(callable): Closure(array): array
  reduce(callable, mixed): Closure(array): mixed
  get(int|string, mixed = null): Closure(array): mixed
  join(string = ''): Closure(array): string
  values(array): list<mixed>
  keys(array): list<array-key>          prepend(mixed): Closure(array): array
  append(mixed): Closure(array): array  slice(int, ?int = null, bool = false): Closure(array): array
  reverse(bool = false): Closure(array): array

Ints
  abs(int): int|float                   negate(int): int|float
  increment(int): int|float             decrement(int): int|float
  isEven(int): bool                     isOdd(int): bool
  isZero(int): bool
  toFloat(int): float
  add(int|float): Closure(int): int|float
  subtract(int|float): Closure(int): int|float
  multiply(int|float): Closure(int): int|float
  divide(int|float): Closure(int): int|float
  modulo(int): Closure(int): int        clamp(int, int): Closure(int): int

Floats
  abs(float): float                     negate(float): float
  isFinite(float): bool                 isNaN(float): bool
  isInfinite(float): bool
  toInt(float): int
  add(float): Closure(float): float     subtract(float): Closure(float): float
  multiply(float): Closure(float): float
  divide(float): Closure(float): float  clamp(float, float): Closure(float): float
  round(int = 0, RoundingMode = HalfAwayFromZero): Closure(float): float

Num
  isInt(int|float): bool                isFloat(int|float): bool
  toString(int|float): string            abs(int|float): int|float
  minimum(int|float): Closure(int|float): int|float
  maximum(int|float): Closure(int|float): int|float

Bools
  not(bool): bool                       andWith(bool): Closure(bool): bool
  orWith(bool): Closure(bool): bool     xorWith(bool): Closure(bool): bool
  toInt(bool): int
  toString(bool): string
```

### Existing contract conventions

| Operation | Shape | Example |
| --- | --- | --- |
| Conversion | `toType(T $value): U` | `Ints::toFloat(int $value): float` |
| Predicate | `isX(T $value): bool` | `Floats::isNaN(float $value): bool` |
| Unary transformation | `operation(T $value): U` | `Str::trim(string $value): string` |
| Configured transformation | `operation(options...): Closure(T): U` | `Str::replace(string|array $search, string|array $replacement): Closure(string): string` |
| Aggregation/access | `operation(T $value): U` | `Arr::count(array $value): int` |
| Pairwise numeric operation | `operation(number): Closure(number): number` | `Num::minimum(int|float $operand): Closure(int|float): int|float` |

## Candidate method policy

### Essential candidates — Phase 1 (implemented)

The approved Phase 1 is now implemented and covered by unit, edge-case, pipe,
and closure-contract tests. Its public methods are:

| Family | Proposed signature | Contract and edge cases | Complexity / allocation |
| --- | --- | --- | --- |
| `Str` | `isEmpty(string $value): bool` | `true` only for `''`; byte-oriented and does not trim or validate UTF-8. | O(1), no closure or extra string. |
| `Str` | `repeat(int $times): Closure(string): string` | Equivalent to `str_repeat`; negative counts are rejected during configuration with `ValueError`. | O(n × times), output allocation required. |
| `Str` | `removePrefix(string $prefix): Closure(string): string` | Removes a matching byte prefix; an empty prefix or absent prefix is a no-op. | O(n), output allocation only when slicing. |
| `Str` | `removeSuffix(string $suffix): Closure(string): string` | Removes a matching byte suffix; an empty suffix or absent suffix is a no-op. | O(n), output allocation only when slicing. |
| `Arr` | `isList(array $value): bool` | Equivalent to `array_is_list`; empty arrays are lists and keys are not modified. | O(n), no output allocation. |
| `Arr` | `hasKey(int|string $key): Closure(array): bool` | Equivalent to `array_key_exists`; a present key with value `null` returns `true`. | Expected O(1), one configured closure. |
| `Arr` | `join(string $separator = ''): Closure(array): string` | Delegates directly to native `implode`, including coercion, warnings, and exceptions. | O(n), output allocation required. |
| `Ints` | `isZero(int $value): bool` | Exact comparison with zero; no truthiness or coercion. | O(1), no allocation. |
| `Floats` | `isInfinite(float $value): bool` | `true` for `INF` and `-INF`, `false` for finite values and `NAN`. | O(1), no allocation. |
| `Floats` | `round(int $precision = 0, RoundingMode $mode = RoundingMode::HalfAwayFromZero): Closure(float): float` | Uses PHP's native `round` and `RoundingMode`; non-finite behavior remains native. | O(1), one configured closure. |
| `Bools` | `xorWith(bool $other): Closure(bool): bool` | Logical exclusive OR with the captured operand. | O(1), one configured closure. |

These methods are intentionally small. `isEmpty` is not an alias for
`trim($value) === ''`; `hasKey` is not `contains`, and `isList` is not a
reindexing operation.

### Complementary candidates — Phase 2 (implemented)

The approved Phase 2 is implemented with value-only callbacks, explicit
accumulator semantics, key preservation, and PHPStan inference fixtures.

| Family | Implemented signature | Contract and complexity |
| --- | --- | --- |
| `Arr::map` | `map(callable $mapper): Closure(array): array` | Uses an explicit value-only loop so strict callback argument validation, exception propagation, and key preservation remain explicit. |
| `Arr::filter` | `filter(callable $predicate): Closure(array): array` | Boolean predicate receives only each value; non-boolean results throw `TypeError` and retained keys are preserved. |
| `Arr::reduce` | `reduce(callable $reducer, mixed $initial): Closure(array): mixed` | Initial accumulator is mandatory; empty arrays return it unchanged and keys are ignored. |
| `Arr::get` | `get(int|string $key, mixed $default = null): Closure(array): mixed` | `array_key_exists` distinguishes an existing `null` from an absent key. |
`Num::sign` remains deferred and is not part of Phase 2.

`Ints::toString` was discarded as redundant with `Num::toString` and is not a
roadmap candidate.

`Arr::get` intentionally returns `mixed`: the receiver array is supplied after
configuration, so its element type cannot be inferred by PHPStan at the
factory call. The behavior is still precise at runtime through
`array_key_exists`.

### Array search vocabulary (implemented)

| Family | Implemented signature | Contract and complexity |
| --- | --- | --- |
| `Arr::find` | `find(callable(TValue): bool $predicate): Closure(array<TKey, TValue>): TValue|null` | Returns the first matching value, passes only the value, and stops at the first `true` result. |
| `Arr::findKey` | `findKey(callable(TValue): bool $predicate): Closure(array<TKey, TValue>): TKey|null` | Returns the first matching key without reindexing or copying the array. |
| `Arr::any` | `any(callable(TValue): bool $predicate): Closure(array<TKey, TValue>): bool` | Short-circuits on the first match; an empty array returns `false`. |
| `Arr::all` | `all(callable(TValue): bool $predicate): Closure(array<TKey, TValue>): bool` | Short-circuits on the first failure; an empty array returns `true`. |

These methods intentionally use explicit loops. `array_filter()` and
`array_reduce()` do not provide the required combination of value-only
callbacks, strict boolean enforcement, generic return types, and short-circuit
behavior without adapters that add complexity and allocations.

### Not planned

The following are intentionally excluded from the next expansion:

| Candidate | Reason |
| --- | --- |
| Regex string methods | They introduce a second pattern language and policy surface; use native `preg_*` callables in a pipe. |
| `Str::reverse` without a suffix | Byte reversal is unsafe for UTF-8 and a Unicode reversal contract is not generally equivalent to grapheme reversal. |
| `Str::normalize` | Requires `intl`, has normalization-form policy, and is not a basic scalar operation. |
| `Arr::groupBy`, `flatten`, `unique` | These are collection abstractions and require broader callback/key contracts than the current scalar vocabulary. |
| Array sorting methods | In-place versus copy semantics, comparator typing, and key preservation are too consequential for an implicit default. |
| `Ints::minimum` / `maximum` and `Floats::minimum` / `maximum` | Redundant with `Num::minimum` / `maximum`, which are already pairwise and preserve numeric result categories. |
| Generic `Num::clamp` | It would blur the existing typed `Ints::clamp` and `Floats::clamp` contracts, especially for `NAN`, infinities, and return types. |
| `Bools::isTrue` / `isFalse` | Redundant for a strictly typed `bool` receiver. |
| Scalar wrapper objects or fluent proxies | Contradict native-type preservation and add allocation/state without improving pipe composition. |

## Semantics to preserve in every proposal

### Types and closures

Every new method must expose a native return type. Configured methods should
use PHPDoc precise enough for PHPStan, for example:

```php
/** @return Closure(array<TKey, TValue>): bool */
  public static function hasKey(int|string $key): Closure;
```

Generic array methods should use `@template TKey` and `@template TValue` only
when the implementation can actually preserve those types. `mixed` must not
be hidden behind an inaccurate generic.

### Strings and Unicode

Existing byte methods remain byte-oriented. Existing Unicode methods require
`mbstring` and reject invalid UTF-8 with `InvalidArgumentException`; they do not
fall back to byte behavior. New methods must declare one of these two contracts
in their name and documentation. A method must not become Unicode-aware merely
because `mbstring` is installed.

### Numbers

Candidates must define PHP integer promotion, floating-point precision,
`NAN`, `INF`, `-INF`, zero division, and invalid bounds before code is written.
No proposal may silently convert a numeric result to a string or clamp a
non-finite value without an explicit contract.

### Arrays

Every array transformation must state whether keys are preserved. Methods
named `values` may reindex; methods named `slice` and `reverse` retain their
existing explicit flags. No new method may infer key policy from the input.

## Composition examples

These examples use existing methods. The Phase 1 examples are illustrative
only until their methods are implemented.

```php
$slug = '  Hello World  '
    |> Str::trim(...)
    |> Str::replace(' ', '-')
    |> Str::toLower(...);

$normalized = ['  A ', ' B ']
    |> Arr::values(...)
    |> static fn (array $values): array => array_map(Str::trim(...), $values);

$scaled = 21
    |> Ints::multiply(2)
    |> Num::minimum(50);
```

Phase 1 usage is now available:

```php
$isValidName = $name
    |> Str::trim(...)
    |> Str::isEmpty(...)
    |> Bools::not(...);

$hasId = $payload |> Arr::hasKey('id');
$isSequence = $payload |> Arr::isList(...);
```

The pipeline can continue through external callables; no adapter or wrapper is
needed when a family boundary changes the native type.

## Implementation priorities

1. **Phase 0 — contract approval:** review the remaining semantic questions.
2. **Phase 1 — low-risk vocabulary:** complete; no additional Phase 1 methods
   are pending.
3. **Phase 2 — collection and policy-heavy operations:** complete; the four
   approved array methods have contract tests, inference fixtures, and a
   dedicated benchmark.
4. **Phase 3 — deferred/rejected review:** evaluate `Num::sign` only after its
   special-value contract is settled; keep `Ints::toString` discarded.

Each implementation must include normal cases, empty values, invalid values,
type boundaries, composition with another family, and a benchmark only when the
operation is expected to be used in a hot path. Existing mutation-testing
expectations must remain evidence-based; equivalent mutants must not be hidden
by broad exclusions.

## Risks and incompatibilities

- Adding a method with an existing name would be a source-compatible change for
  most callers but could alter callable discovery or documentation tooling; all
  names must be checked before implementation.
- `Str::repeat`, `Arr::join`, and `Floats::round` inherit version-sensitive
  native behavior. Their tests must run on every supported PHP version.
- `Arr::get` intentionally returns `mixed` because its receiver is supplied
  after configuration; callers should narrow the result before a typed pipe
  transition.
- New Unicode methods would require the same `mbstring` deployment condition as
  the existing Unicode family. No optional extension becomes a runtime
  dependency without an explicit contract decision.
- More configured methods increase closure creation when constructed inside a
  loop. Documentation must recommend reuse, and benchmarks must separate
  closure creation from execution.
- PHP 8.6 PFA may reduce syntax overhead for native and user-defined callables,
  but it does not remove the need for a stable semantic vocabulary or change
  the package's PHP 8.5 baseline.

## Reference material

These sources informed the vocabulary review; they do not create dependencies
or override this package's contracts.

- [PHP string functions](https://www.php.net/manual/en/ref.strings.php) and
  [PHP array functions](https://www.php.net/manual/en/ref.array.php)
- [`array_is_list`](https://www.php.net/manual/en/function.array-is-list.php),
  [`array_key_exists`](https://www.php.net/manual/en/function.array-key-exists.php),
  and [`str_repeat`](https://www.php.net/manual/en/function.str-repeat.php)
- [Symfony String component](https://symfony.com/doc/current/components/string.html)
- [Laravel strings](https://laravel.com/docs/12.x/strings) and
  [Laravel collections](https://laravel.com/docs/12.x/collections)
- [MDN String](https://developer.mozilla.org/en-US/docs/Web/JavaScript/Reference/Global_Objects/String)
  and [MDN Array](https://developer.mozilla.org/en-US/docs/Web/JavaScript/Reference/Global_Objects/Array)
- [Kotlin strings](https://kotlinlang.org/docs/strings.html) and
  [Kotlin collections](https://kotlinlang.org/docs/collections-overview.html)
- [Rust `str`](https://doc.rust-lang.org/std/primitive.str.html),
  [Rust slices](https://doc.rust-lang.org/std/primitive.slice.html), and
  [Rust `bool`](https://doc.rust-lang.org/std/primitive.bool.html)
- PHP [partial function application v2 RFC](https://wiki.php.net/rfc/partial_function_application_v2)
  and [scalar extension methods RFC](https://wiki.php.net/rfc/extension_methods_scalars)

## Approval boundary

This roadmap records the approved Phases 1 and 2. The next expansion requires a
separate reviewed decision on `Num::sign` or another candidate; it must not be
inferred automatically from the completed catalogue.
