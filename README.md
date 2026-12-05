<p align="center">
  <img src=".github/assets/banner.svg" alt="omegaalfa/scalar-methods: a typed, pipe-first scalar vocabulary for PHP" width="100%">
</p>

# omegaalfa/scalar-methods

![CI](https://github.com/omegaalfa/scalar-methods/actions/workflows/ci.yml/badge.svg)
![PHP](https://img.shields.io/badge/PHP-8.5%2B-777BB4?logo=php&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-blue.svg)

> Native PHP values, a coherent scalar vocabulary, and pipelines that read like transformations.

`omegaalfa/scalar-methods` is a small, functional API with 80 public methods
for composing operations on PHP strings, arrays, integers, floats, booleans,
and numbers. It gives native values a method-like vocabulary without turning
them into objects.

```php
use Omegaalfa\ScalarMethods\Str;

$output = '  Hello World.../  '
    |> Str::trim(...)
    |> Str::replace(' ', '-')
    |> Str::replace(['.', '/', '…'], '')
    |> Str::toLower(...)
    |> Str::append('.html');

// hello-world.html
```

## Why this library exists

PHP's standard library is powerful, but scalar functions have accumulated
different names, argument orders, and byte/Unicode assumptions. PHP 8.6's
partial function application makes composition shorter; it does not define a
consistent scalar vocabulary.

This package supplies that vocabulary in userland. The pipe is only the
composition mechanism. Values remain values, return types remain native, and
ordinary user-defined callables can be inserted into the same pipeline.

The design is informed by the discussion around scalar methods and PFA:

- [Partial Function Application v2 RFC](https://wiki.php.net/rfc/partial_function_application_v2)
- [Scalar Extension Methods RFC](https://wiki.php.net/rfc/extension_methods_scalars)

## Design principles

- **Pipe-first:** the receiver is always the first logical value.
- **Native values:** no wrappers, proxies, reflection, magic methods, or global state.
- **Typed composition:** unary methods are first-class callables; configured operations return typed `Closure` instances.
- **Explicit Unicode:** byte-oriented and UTF-8 operations have different names.
- **Predictable errors:** native PHP promotion and exceptional behavior are preserved where appropriate.
- **Zero runtime dependencies:** Composer is used only for installation and development tooling.

## Requirements

- PHP `^8.5`.
- `mbstring` is optional.
- `intl` is optional and is not required by the core API.

The package requires PHP 8.5 because the primary interface uses the native pipe
operator. PHP 8.6 is supported and included in CI for PFA interoperability.

```bash
composer require omegaalfa/scalar-methods
```

## Quickstart

From a fresh checkout:

```bash
git clone https://github.com/omegaalfa/scalar-methods.git
cd scalar-methods
composer install
composer test
```

The package is released under the MIT license. See [`LICENSE`](LICENSE).

## API at a glance

| Family | Unary operations | Configured operations |
| --- | --- | --- |
| `Str` | `trim`, `toLower`, `toUpper`, `length`, `isEmpty`, Unicode methods | `contains`, `startsWith`, `endsWith`, `replace`, `append`, `prepend`, `repeat`, `removePrefix`, `removeSuffix`, `substring`, `split`, `pad` |
| `Arr` | `count`, `isEmpty`, `isList`, `first`, `last`, `values`, `keys` | `contains`, `hasKey`, `find`, `findKey`, `any`, `all`, `map`, `filter`, `reduce`, `get`, `join`, `prepend`, `append`, `slice`, `reverse` |
| `Ints` | `abs`, `negate`, `increment`, `decrement`, `isEven`, `isOdd`, `isZero`, `toFloat` | `add`, `subtract`, `multiply`, `divide`, `modulo`, `clamp` |
| `Floats` | `abs`, `negate`, `isFinite`, `isNaN`, `isInfinite`, `toInt` | `add`, `subtract`, `multiply`, `divide`, `clamp`, `round` |
| `Num` | `isInt`, `isFloat`, `toString`, `abs` | `minimum`, `maximum` |
| `Bools` | `not`, `toInt`, `toString` | `andWith`, `orWith`, `xorWith` |

Full contracts and naming conventions live in
[`docs/API-DESIGN.md`](docs/API-DESIGN.md).

## Complete API examples

The following snippets cover every public method. Configured methods are shown
with their receiver applied immediately; the returned closures can be reused
or passed to the pipe.

### `Str`

```php
use Omegaalfa\ScalarMethods\Str;

Str::trim('  php  ');                         // 'php'
Str::toLower('PHP');                          // 'php'
Str::toUpper('php');                          // 'PHP'
Str::length('php');                           // 3 (bytes)
Str::isEmpty('');                             // true
Str::toLowerUnicode('ÁRVORE');                // 'árvore' (mbstring)
Str::toUpperUnicode('árvore');                // 'ÁRVORE' (mbstring)
Str::unicodeLength('árvore');                 // 6 (mbstring)
Str::contains('php')('modern php');            // true
Str::startsWith('php')('php 8.5');             // true
Str::endsWith('.php')('index.php');            // true
Str::replace(' ', '-')('hello world');         // 'hello-world'
Str::append('.html')('index');                 // 'index.html'
Str::prepend('/var/')('www');                  // '/var/www'
Str::repeat(3)('ab');                          // 'ababab'
Str::removePrefix('v1-')('v1-users');          // 'users'
Str::removeSuffix('.tmp')('cache.tmp');       // 'cache'
Str::substring(1, 3)('abcdef');                // 'bcd'
Str::split(',', 2)('a,b,c');                   // ['a', 'b,c']
Str::pad(5, '0', STR_PAD_LEFT)('42');          // '00042'
```

### `Arr`

```php
use Omegaalfa\ScalarMethods\Arr;

$items = ['first' => 1, 7 => 2, 9 => null];

Arr::count($items);                            // 3
Arr::isEmpty([]);                              // true
Arr::isList([10, 20]);                         // true
Arr::first($items);                            // 1
Arr::last($items);                             // null
Arr::contains(2)($items);                      // true
Arr::hasKey(9)($items);                        // true, including null values
Arr::find(static fn (mixed $v): bool => $v === 2)($items); // 2
Arr::findKey(static fn (mixed $v): bool => $v === 2)($items); // 7
Arr::any(static fn (mixed $v): bool => $v === 2)($items); // true
Arr::all(static fn (mixed $v): bool => $v !== null)($items); // false
Arr::map(static fn (int $v): int => $v * 2)(['a' => 2]); // ['a' => 4]
Arr::filter(static fn (mixed $v): bool => $v !== null)($items); // keys preserved
Arr::reduce(static fn (int $carry, int $v): int => $carry + $v, 0)([1, 2, 3]); // 6
Arr::get('missing', 'fallback')($items);      // 'fallback'
Arr::values($items);                           // [1, 2, null]
Arr::keys($items);                             // ['first', 7, 9]
Arr::join('|')([1, 2, 3]);                    // '1|2|3'
Arr::prepend(0)([1, 2]);                       // [0, 1, 2]
Arr::append(3)([1, 2]);                        // [1, 2, 3]
Arr::slice(1, 1, true)([10, 20, 30]);          // [1 => 20]
Arr::reverse(true)([10, 20]);                  // [1 => 20, 0 => 10]
```

### `Ints`

```php
use Omegaalfa\ScalarMethods\Ints;

Ints::abs(-4);                                  // 4
Ints::negate(4);                                // -4
Ints::increment(4);                             // 5
Ints::decrement(4);                             // 3
Ints::isEven(4);                                // true
Ints::isOdd(5);                                 // true
Ints::isZero(0);                                // true
Ints::toFloat(4);                              // 4.0
Ints::add(2)(4);                                // 6
Ints::subtract(2)(4);                           // 2
Ints::multiply(2)(4);                           // 8
Ints::divide(2)(5);                             // 2.5
Ints::modulo(3)(10);                            // 1
Ints::clamp(0, 10)(12);                         // 10
```

### `Floats`

```php
use Omegaalfa\ScalarMethods\Floats;

Floats::abs(-4.5);                              // 4.5
Floats::negate(4.5);                            // -4.5
Floats::isFinite(4.5);                          // true
Floats::isNaN(NAN);                             // true
Floats::isInfinite(INF);                       // true
Floats::toInt(4.9);                             // 4
Floats::add(0.5)(4.0);                          // 4.5
Floats::subtract(0.5)(4.0);                     // 3.5
Floats::multiply(2.0)(4.0);                     // 8.0
Floats::divide(2.0)(5.0);                       // 2.5
Floats::clamp(0.0, 10.0)(12.0);                // 10.0
Floats::round(2)(1.235);                        // 1.24
```

### `Num`

```php
use Omegaalfa\ScalarMethods\Num;

Num::isInt(4);                                  // true
Num::isFloat(4.5);                              // true
Num::toString(4.5);                             // '4.5'
Num::abs(-4.5);                                 // 4.5
Num::minimum(10)(12);                           // 10
Num::maximum(10)(12);                           // 12
```

### `Bools`

```php
use Omegaalfa\ScalarMethods\Bools;

Bools::not(false);                             // true
Bools::andWith(true)(true);                    // true
Bools::orWith(false)(true);                    // true
Bools::xorWith(true)(false);                   // true
Bools::toInt(true);                            // 1
Bools::toString(false);                        // '0'
```

## Composition patterns

Unary methods can be passed directly to the pipe or to functions such as
`array_map()`:

```php
use Omegaalfa\ScalarMethods\Str;

$titles = array_map(Str::toUpper(...), ['one', 'two', 'three']);

$slug = '  Functional PHP  '
    |> Str::trim(...)
    |> Str::toLower(...)
    |> Str::replace(' ', '-');
```

Configured operations put options first and return a closure receiving the
value:

```php
use Omegaalfa\ScalarMethods\Arr;
use Omegaalfa\ScalarMethods\Str;

$hasError = Str::contains('error')($message);
$hasAdmin = Arr::contains('admin')($roles);
$isHtml = Str::endsWith('.html')($path);
$withoutPrefix = Str::removePrefix('v1-')('v1-resource');
$joined = Arr::join(',')(['one', 'two']);
$mapped = Arr::map(static fn (int $value): int => $value * 2)([1 => 10, 4 => 20]);
$firstLarge = [1, 2, 3] |> Arr::find(static fn (int $value): bool => $value > 1);
$hasLarge = [1, 2, 3] |> Arr::any(static fn (int $value): bool => $value > 2);
```

Different families compose without wrappers:

```php
use Omegaalfa\ScalarMethods\Arr;
use Omegaalfa\ScalarMethods\Ints;
use Omegaalfa\ScalarMethods\Str;

$result = [' 10 ', '20', '30']
    |> Arr::values(...)
    |> (static fn (array $items): array => array_map(Str::trim(...), $items))
    |> (static fn (array $items): int => array_sum(array_map(static fn (string $item): int => (int) $item, $items)))
    |> Ints::multiply(2);
```

## String semantics

`length()`, `toLower()`, and `toUpper()` are explicitly byte-oriented. The
UTF-8 methods `unicodeLength()`, `toLowerUnicode()`, and `toUpperUnicode()`
require the native `mbstring` extension and never silently fall back to bytes.
Without it, they throw `LogicException`; Composer polyfills do not count as the
native extension. When `mbstring` is available, invalid UTF-8 is rejected with
`InvalidArgumentException`; byte-oriented methods do not validate encoding.

## Numeric and array semantics

- Integer overflow follows PHP's native promotion to `float`.
- `Ints` has an integer receiver, but its arithmetic options accept `int|float`
  and may return `float`, `NaN`, or infinity according to native PHP numeric
  promotion. It is not a strict-integer arithmetic namespace.
- Division and modulo by zero throw `DivisionByZeroError`.
- Invalid clamp ranges throw `InvalidArgumentException`.
- `Floats::toInt()` truncates representable finite values and throws
  `RangeException` for `NaN`, infinities, and values outside the platform's int
  range. It does not emit a conversion warning for rejected inputs.
- `NaN` and infinities remain native floating-point values; `Floats::clamp()`
  preserves a `NaN` receiver, rejects `NaN` bounds, and accepts ordered
  infinite bounds.
- `Arr::contains()` uses strict comparison.
- `Arr::hasKey()` accepts only `int|string` keys and distinguishes a missing
  key from a present key whose value is `null`.
- `Arr::map()` and `Arr::filter()` pass values only and preserve all keys,
  including sparse numeric keys.
- `Arr::find()` and `findKey()` return the first matching value/key and
  short-circuit; `find()` returns `null` when no value matches.
- `Arr::any()` and `all()` short-circuit and use the conventional empty-array
  identities `false` and `true`, respectively.
- Array search predicates must return `bool`; other return types throw
  `TypeError`, and callback parameter type errors propagate unchanged.
- `Arr::map()`, `Arr::filter()`, and `Arr::reduce()` use explicit value-only
  loops so strict callback argument validation and exception propagation match
  direct callable invocation.
- `Arr::filter()` requires the predicate to return `bool`; other return types
  throw `TypeError`.
- `Arr::reduce()` requires an initial accumulator and returns it for an empty
  array.
- `Arr::get()` distinguishes an absent key from an existing key containing
  `null`.
- `Str::removePrefix()` and `removeSuffix()` are byte-oriented; empty or
  absent affixes leave the value unchanged.
- `Str::repeat()` rejects negative counts when configured.
- `Floats::round()` uses PHP's native `RoundingMode` enum.
- `Num::minimum()` and `maximum()` propagate `NaN` from either operand. When
  both operands are zero, minimum returns `-0.0` and maximum returns `0.0`.
  For equal non-zero int/float operands, the captured operand remains the first
  native `min`/`max` operand and therefore determines the returned type.
- Empty `Arr::first()` and `Arr::last()` return `null`.
- Array key behavior follows PHP, including `preserveKeys` for slicing/reversing.

## PHP 8.6 PFA and future scalar methods

PFA is useful for delaying arguments to existing callables. This library stays
useful because it standardizes names, receiver position, return types, and
cross-family composition. It does not emulate PFA or speculative extension
syntax. The scalar-method RFC describes a mechanism while leaving vocabulary to
userland; these contracts can map to a future native implementation without
wrapper objects.

## Quality and reproducibility

```bash
composer test
composer run quality:stan
composer run quality:cs
composer run test-coverage
composer run quality:mutation
composer run quality:mutation:php85
composer validate --strict
```

The quality scripts enforce at least 95% line coverage, 90% mutation score,
and 100% mutation code coverage. The isolated no-`mbstring` regression is
executed separately because child-process coverage cannot be merged by
PHPUnit/Xdebug.

The focused Phase 1 benchmark for the new configured operations is also
reproducible:

```bash
php benchmarks/phase1.php 100000
php8.5 benchmarks/arrays.php 100000
php8.6 benchmarks/arrays.php 100000
```

It reports median and p95 elapsed milliseconds for native and Scalar Methods
closures, with reused and newly created closures measured separately. The
existing [`benchmarks/strings.php`](benchmarks/strings.php) remains the
pipeline and memory benchmark; `benchmarks/arrays.php` additionally compares
lists, associative arrays, sparse arrays, different sizes, and PHP 8.6 PFA.

Run the benchmark with warmup, seven measured samples, median/p95 timings, and
separate measurements for creation, reused execution, and recreate-and-execute:

```bash
php8.5 benchmarks/strings.php 100000
php8.6 benchmarks/strings.php 100000
```

The benchmark retains equivalent callable structures for the reusable native and
Scalar Methods cases: four steps plus one pipeline closure. The inline pipe case
intentionally has one callable and is reported separately. It measures the
steps container, pipeline closure, complete retained pipeline, peak usage, and
memory after release. Timings are printed in microseconds per operation with
median and p95. Reuse the returned closure when a configured operation is used
more than once; creating `Str::replace(...)` or another configured operation in
the hot loop measures construction overhead and allocates a new closure each
time.

Symfony String and Laravel Stringable are optional comparisons when their
packages are installed. PFA is included only on PHP 8.6 or newer. The benchmark
does not claim cross-machine performance equivalence; run both PHP versions on
the target environment.

`benchmarks/arrays.php` isolates each operation, shape, size, and implementation
in a child process, reports closure retention and post-release memory, and uses
one warmup plus five measured samples. Its default is 100,000 iterations.

For a reproducible PHP 8.5 Infection run with `mbstring` and Xdebug, use
`composer run quality:mutation:php85`. The command builds an isolated Debian
container with the normal shared-extension runtime and a second PHP 8.5 CLI
binary compiled without `mbstring` for the explicit no-extension regression
test. Reports are written to `/tmp/scalar-methods-infection-reports`, outside
the project tree.

## Documentation

- [API design and contracts](docs/API-DESIGN.md)
- [Performance and memory audit](docs/PERFORMANCE-AUDIT.md)
- [Português do Brasil](docs/README.pt-BR.md)

## Status and scope

The project favors a small, explicit API over aliases for every standard
library function. Operations are added when they improve composition or clarify
a native inconsistency; speculative abstractions are out of scope.

## License

MIT
