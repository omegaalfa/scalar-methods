<p align="center">
  <img src=".github/assets/banner.svg" alt="omegaalfa/scalar-methods: a typed, pipe-first scalar vocabulary for PHP" width="100%">
</p>

# omegaalfa/scalar-methods

![CI](https://github.com/omegaalfa/scalar-methods/actions/workflows/ci.yml/badge.svg)
![PHP](https://img.shields.io/badge/PHP-8.5%2B-777BB4?logo=php&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-blue.svg)

> Native PHP values, a coherent scalar vocabulary, and pipelines that read like transformations.

`omegaalfa/scalar-methods` is a small, functional API for composing operations
on PHP strings, arrays, integers, floats, booleans, and numbers. It gives
native values a method-like vocabulary without turning them into objects.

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

- [Original PHP discussion](https://www.reddit.com/r/PHP/comments/1ybx32s/partial_function_application_in_php_86_is_such_a/)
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
| `Arr` | `count`, `isEmpty`, `isList`, `first`, `last`, `values`, `keys` | `contains`, `hasKey`, `map`, `filter`, `reduce`, `get`, `join`, `prepend`, `append`, `slice`, `reverse` |
| `Ints` | `abs`, `negate`, `increment`, `decrement`, `isEven`, `isOdd`, `isZero`, `toFloat` | `add`, `subtract`, `multiply`, `divide`, `modulo`, `clamp` |
| `Floats` | `abs`, `negate`, `isFinite`, `isNaN`, `isInfinite`, `toInt` | `add`, `subtract`, `multiply`, `divide`, `clamp`, `round` |
| `Num` | `isInt`, `isFloat`, `toString`, `abs` | `minimum`, `maximum` |
| `Bools` | `not`, `toInt`, `toString` | `andWith`, `orWith`, `xorWith` |

Full contracts and naming conventions live in
[`docs/API-DESIGN.md`](docs/API-DESIGN.md).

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
- Division and modulo by zero throw `DivisionByZeroError`.
- Invalid clamp ranges throw `InvalidArgumentException`.
- `NaN` and infinities remain native floating-point values; `Floats::clamp()`
  preserves a `NaN` receiver, rejects `NaN` bounds, and accepts ordered
  infinite bounds.
- `Arr::contains()` uses strict comparison.
- `Arr::hasKey()` accepts only `int|string` keys and distinguishes a missing
  key from a present key whose value is `null`.
- `Arr::map()` and `Arr::filter()` pass values only and preserve all keys,
  including sparse numeric keys.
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

For a reproducible PHP 8.5 Infection run with dynamically loaded `mbstring` and
Xdebug, use `composer run quality:mutation:php85`. The command uses an isolated
Debian container and rejects PHP builds where `mbstring` is compiled in, because
the suite must also verify the `php -n` behavior.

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
