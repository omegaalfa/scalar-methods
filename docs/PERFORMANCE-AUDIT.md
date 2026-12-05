# Performance and memory audit

## Scope

This audit covers the public scalar operations, configured closures, and the
benchmark methodology. The public API and the stateless architecture were not
changed. The benchmark was changed because its former memory comparison was
not equivalent: Scalar Methods retained four configured closures inside every
pipeline, while the native case retained one pipeline closure.

## Methodology

`benchmarks/strings.php` runs memory and latency phases in separate child PHP
processes, so process peak memory and retained structures cannot contaminate
latency measurements. It uses:

- PHP 8.5.4 and PHP 8.6.0, CLI, with the installed Xdebug extension;
- two warmup samples and seven measured samples;
- 100,000 operations per sample;
- 10,000 retained pipeline structures for memory measurements;
- median and p95 in microseconds per operation;
- separate creation, reused execution, and recreate-and-execute timings;
- retained memory for the steps container, pipeline closure, complete pipeline,
  peak memory, and memory after release.

The reusable native and Scalar Methods cases both retain four steps and one
pipeline closure. The inline pipe case intentionally retains one callable and
is not a memory-equivalent replacement for a configured pipeline. PFA is only
available in PHP 8.6.

## Results

The following results were produced locally with:

```bash
php8.5 benchmarks/strings.php 100000
php8.6 benchmarks/strings.php 100000
```

Timing columns are `median/p95` in `µs/op`. Memory columns are bytes for 10,000
retained structures. `create` measures construction only, `reuse` invokes one
preconfigured pipeline repeatedly, and `recreate` constructs and invokes a new
pipeline for every operation.

### PHP 8.5.4

| Case | Create | Reuse | Recreate | Peak | Steps | Pipeline | Full | After release | Callables |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| Native, reused | 0.654 / 0.657 | 1.295 / 1.314 | 1.987 / 2.007 | 29,146,384 | 17,786,296 | 25,386,296 | 29,146,296 | 0 | 4 |
| Scalar Methods, reused | 1.021 / 1.031 | 1.615 / 1.635 | 2.688 / 2.718 | 36,666,384 | 25,306,296 | 32,906,296 | 36,666,296 | 0 | 4 |
| Native pipe, inline | 0.462 / 0.486 | 1.494 / 1.500 | 1.951 / 1.958 | 13,786,384 | 10,026,296 | 7,866,296 | 13,786,296 | 0 | 1 |
| Symfony String | 0.419 / 0.424 | 7.424 / 7.438 | 7.897 / 7.988 | 10,026,384 | 6,266,296 | 4,106,296 | 10,026,296 | 0 | 1 |

### PHP 8.6.0

| Case | Create | Reuse | Recreate | Peak | Steps | Pipeline | Full | After release | Callables |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| Native, reused | 0.494 / 0.501 | 1.204 / 1.214 | 1.741 / 1.760 | 13,786,424 | 2,426,296 | 10,026,296 | 13,786,296 | 0 | 4 |
| Scalar Methods, reused | 1.048 / 1.060 | 1.544 / 1.565 | 2.592 / 2.623 | 36,666,424 | 25,306,296 | 32,906,296 | 36,666,296 | 0 | 4 |
| Native pipe, inline | 0.379 / 0.384 | 1.269 / 1.285 | 1.666 / 1.691 | 6,186,424 | 2,426,296 | 266,296 | 6,186,296 | 0 | 1 |
| PFA, reused | 0.807 / 0.819 | 1.181 / 1.193 | 2.040 / 2.065 | 21,386,424 | 10,026,296 | 17,626,296 | 21,386,296 | 0 | 4 |
| Symfony String | 0.381 / 0.385 | 7.159 / 7.190 | 7.533 / 7.645 | 6,186,424 | 2,426,296 | 266,296 | 6,186,296 | 0 | 1 |

The lower PHP 8.6 native allocation figures are process/runtime behavior, not
an API guarantee. The benchmark must therefore be run on the deployment
runtime rather than treated as a portable absolute.

## Cause of the former 30.7 MB result

The old benchmark retained 10,000 results from a factory that created four
Scalar Methods closures and a pipeline closure. Its native comparison retained
10,000 single pipeline closures. The reported values were therefore roughly:

| Old case | Retained bytes |
| --- | ---: |
| Native | 266,296 |
| Scalar Methods | 30,746,296 |

Those numbers measured different object graphs. With equivalent four-step
containers, the corrected benchmark reports 29,146,384 bytes for native and
36,666,384 bytes for Scalar Methods on PHP 8.5. The remaining difference is
consistent with method first-class callables and their captured closure
representation; it is not caused by hidden global state or wrappers.

## Allocation and call overhead

- Unary first-class method callables such as `Str::trim(...)` are native PHP
  `Closure` instances and have a real allocation cost.
- Configured operations capture their options in a static arrow function. This
  avoids `$this` capture and global state, but cannot avoid the closure required
  by the public contract.
- Reusing a configured closure removes construction from the hot path. On the
  measured PHP 8.6 run, Scalar Methods changed from `2.592 µs/op` when
  recreated to `1.544 µs/op` when reused.
- The library does not add wrappers, proxy objects, reflection, or a global
  cache. No source optimization was justified by the measurements without
  changing the API or introducing state.

### Validation overhead

An isolated PHP 8.6 CLI microbenchmark with 100,000 calls, seven measured
samples and Xdebug disabled measured the added validation cost as follows:

| Operation | Before validation | After validation |
| --- | ---: | ---: |
| `Floats::clamp()` median | 0.024 µs/op | 0.046 µs/op |
| `Floats::clamp()` p95 | 0.028 µs/op | 0.046 µs/op |
| Unicode lowercase median | 0.061 µs/op | 0.123 µs/op |
| Unicode lowercase p95 | 0.065 µs/op | 0.128 µs/op |

The clamp validation is paid once for bounds and once for the receiver's
`NaN` check. UTF-8 validation is intentionally paid only by explicitly named
Unicode operations; byte-oriented methods are unchanged.

### Phase 1 operation benchmark

The focused benchmark in `benchmarks/phase1.php` uses 100,000 operations, two
warmup samples, and seven measured samples. Its values are elapsed
milliseconds per 100,000 operations; median and p95 are reported separately.
It compares a reused native closure with a reused library closure, then repeats
the comparison while creating a closure for every operation.

| PHP | Operation | Native reuse | Library reuse | Native create | Library create |
| --- | --- | ---: | ---: | ---: | ---: |
| 8.5.4 | `Str::repeat` | 3.922 / 4.765 | 4.566 / 5.053 | 10.168 / 11.204 | 13.742 / 14.045 |
| 8.5.4 | `Str::removePrefix` | 3.658 / 3.968 | 4.872 / 5.545 | 9.602 / 9.860 | 15.013 / 15.723 |
| 8.5.4 | `Arr::join` | 4.252 / 4.928 | 24.789 / 25.334 | 10.562 / 10.998 | 35.778 / 39.716 |
| 8.5.4 | `Floats::round` | 3.436 / 3.558 | 4.297 / 4.689 | 10.098 / 11.037 | 15.687 / 16.253 |
| 8.5.4 | `Bools::xorWith` | 1.804 / 2.212 | 2.275 / 2.662 | 7.796 / 8.284 | 11.195 / 11.390 |
| 8.6.0 | `Str::repeat` | 3.782 / 4.020 | 4.144 / 5.051 | 5.807 / 6.091 | 13.658 / 13.793 |
| 8.6.0 | `Str::removePrefix` | 3.768 / 7.038 | 4.847 / 5.179 | 5.334 / 6.038 | 14.951 / 16.072 |
| 8.6.0 | `Arr::join` | 4.210 / 4.758 | 19.184 / 19.993 | 7.057 / 7.899 | 37.373 / 41.515 |
| 8.6.0 | `Floats::round` | 3.624 / 4.990 | 4.644 / 5.385 | 5.212 / 7.842 | 16.935 / 23.567 |
| 8.6.0 | `Bools::xorWith` | 1.957 / 2.724 | 2.502 / 2.771 | 3.553 / 3.676 | 11.869 / 12.766 |

`Arr::join` now delegates directly to `implode`; its remaining cost is the
configured closure call, not element normalization. These are local CLI
results, not portable performance guarantees.

### Phase 2 array benchmark

`benchmarks/arrays.php` uses lists, associative arrays, and sparse arrays at
sizes 4 and 100. It runs one warmup sample and five measured samples. Every
case reports closure creation, reused execution, and recreate-and-execute as
`median/p95` in microseconds per operation. PHP 8.6 PFA is included for
`map`, `filter`, and `reduce`; `get` has no semantically equivalent native PFA
shape in this comparison.

The benchmark input is intentionally separated from the contract tests. The
library uses explicit loops for `map`, `filter`, and `reduce`: this preserves
strict callback argument validation, value-only callback contracts, exception
propagation, and exact key behavior. Native `array_map` is not a drop-in
replacement under `strict_types`; it coerces scalar callback arguments in cases
where a direct callback invocation raises `TypeError`. `filter` additionally
requires a strict boolean result, and `reduce` keeps its mandatory accumulator.

Representative isolated scenarios with `100000` iterations produced the
following values. Each timing cell is `median/p95` in microseconds per
operation; the columns are creation, reused execution, and recreation. Memory
is `closure/retained/peak/after-release` in bytes.

| PHP | Shape/size | Case | Create | Reuse | Recreate | Memory |
| --- | --- | --- | ---: | ---: | ---: | ---: |
| 8.5.4 | associative/100 | `map` scalar | 0.839/1.045 | 28.116/28.691 | 28.656/30.219 | 1,144/11,960,248/10,896/253,184 |
| 8.5.4 | associative/100 | `map` native | 0.554/0.555 | 22.560/23.051 | 23.113/23.295 | 760/7,989,176/9,248/122,496 |
| 8.6.0 | associative/100 | `map` scalar | 0.790/0.806 | 29.983/30.227 | 30.710/31.188 | 760/7,989,176/10,936/122,496 |

The command prints the complete matrix for all four operations, three shapes,
both sizes, native/library implementations, and PFA where available. The
parent dispatches every scenario to an independent child process. The complete
matrix was smoke-tested at 1,000 iterations; the representative rows above
were run at 100,000 iterations. Results should not be compared across machines
without controlling CPU, extensions, and JIT settings.

The array-search benchmark adds `find`, `findKey`, `any`, and `all`. Native
comparison closures use explicit loops and invoke an equivalent predicate, so
they measure the same callback and short-circuit contract rather than a
callback-free special case. At 1,000 iterations, PHP 8.5 associative/sparse
size-100 scenarios showed Scalar Methods reuse medians of approximately
1.7–3.1 µs for `find`, `findKey`, and `any`, while `all` measured about
41 µs because its predicate traversed all 100 elements; PHP 8.6 showed the
same shape, with Scalar Methods around 1.7–3.8 µs and `all` around 42 µs.
These are smoke-benchmark observations, not cross-machine performance claims.

## Coverage subprocess note

The no-`mbstring` Unicode contract test intentionally starts a separate PHP
process with `-n`. Its assertions validate runtime behavior, but that child
process is not merged into PHPUnit's coverage map. This is a PHPUnit/Xdebug
process-boundary limitation, not evidence that the branch is untested. The
three isolated extension guards are explicitly marked as non-mergeable for
coverage purposes; the parent test remains part of the suite and asserts the
subprocess result. With that documented boundary, the enforced line threshold
is 95% on both supported runtimes.

PHP 8.5 mutation testing is reproducible with
`composer run quality:mutation:php85`. The helper builds a Debian container
from `php:8.5-cli-bookworm`, installs `mbstring` and Xdebug, and compiles a
second PHP 8.5 CLI binary without `mbstring` for the subprocess regression.
No host PHP binary, extension directory, or library path is mounted. Reports
are mounted at `/tmp/scalar-methods-infection-reports`, outside the project.
The final PHP 8.5 run generated 301 mutants, killed 276, and left 25
survivors at 91% MSI; mutation code coverage was 100%. PHP 8.6 generated 304
mutants, killed 279, and also reached 91% MSI with 100% mutation code
coverage. The eight non-equivalent `Num` survivors from the previous run were
eliminated by explicit `fdiv()` regressions.

## Surviving mutation audit

The pre-fix Infection run generated 256 mutants: 238 killed and 18 escaped.
The semantic fix run initially exposed 31 survivors; eight `Num` mutations
were proven non-equivalent and killed by regression tests. The final 25 are
classified in `SEMANTIC_CONTRACT_FIX_REPORT.md`: the `Floats` boundary
mutations and the `Ints` overflow/conversion mutations are equivalent on the
64-bit CI runtime, with explicitly documented differences on 32-bit PHP.

| Mutants | Location | Mutation | Equivalence proof |
| ---: | --- | --- | --- |
| 1–4 | `Ints::abs()` overflow branch | Remove the float cast or change `+1` to `+0`, `+2`, or `-1` | On PHP's 64-bit integer platform, `PHP_INT_MAX` is already rounded to the same IEEE-754 `float`; all expressions produce the same `float` value and type. |
| 5–8 | `Ints::negate()` overflow branch | Remove the float cast or change `+1` to `+0`, `+2`, or `-1` | The same IEEE-754 rounding makes each expression equal to `(float) PHP_INT_MAX + 1`. |
| 9–12 | `Ints::increment()` overflow branch | Remove the float cast or change `+1` to `+0`, `+2`, or `-1` | Integer overflow promotes the expression to `float`, and the adjacent representable values are indistinguishable at this magnitude. |
| 13–16 | `Ints::decrement()` overflow branch | Remove the float cast or change `-1` to `-0`, `-2`, or `+1` | The same precision boundary makes the resulting `float` equal to the original expression. |
| 17 | `Ints::toFloat()` | Remove the `(float)` cast | The declared `: float` return type coerces the returned `int` to `float`; the public contract and runtime result are unchanged. |

These mutants were checked against the boundary values and their runtime
types, not excluded from the mutation run. Killing them would require tests
that distinguish source-level expressions with identical observable PHP
results, or changing the implementation to a different but semantically
equivalent expression. No artificial test or source change was introduced.

## Limitations

- The measurements use CLI and the local Xdebug-enabled PHP builds; production
  builds without Xdebug will differ.
- Symfony String is installed in this checkout and is included in the results;
  Laravel Stringable is not installed, so no fabricated comparison is included.
- PFA is a PHP 8.6 feature and cannot be measured on PHP 8.5.
- `memory_get_usage()` measures Zend-managed process memory, not allocator-level
  native allocations or RSS. Use a profiler when allocator or RSS attribution
  is required.
