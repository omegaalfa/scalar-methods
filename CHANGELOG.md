# Changelog

All notable changes to this project will be documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Changed

- `Floats::toInt()` now rejects non-representable values, `NaN`, and infinity
  with `RangeException` while preserving truncation for valid finite values.
- `Num::minimum()` and `maximum()` now propagate `NaN` and define signed-zero
  results consistently.
- Infection PHP 8.5 quality runs use an isolated, path-independent container
  workflow and write reports outside the project tree.

### Added

- `Arr::find()`, `findKey()`, `any()`, and `all()` with strict boolean,
  value-only predicates and short-circuit evaluation.
- `Arr::first()` and `last()` now delegate to PHP 8.5's native
  `array_first()` and `array_last()`.

## [1.0.0-rc.1] - 2026-12-05

This release candidate establishes the initial public API for the package.

### Added

- Pipe-first scalar operations for strings, arrays, integers, floats, booleans
  and numeric values.
- Native PHP types, unwrapped values, stateless final classes and PSR-4
  autoloading.
- Explicit byte-oriented and Unicode-aware string operations.
- PHP 8.5 native pipe composition, with conditional PHP 8.6 PFA examples and
  tests where available.

### Documentation

- API design, roadmap, performance and Portuguese documentation.
- Reproducible quality, mutation-testing and benchmark instructions.

[Unreleased]: https://github.com/omegaalfa/scalar-methods/compare/1.0.0-rc.1...HEAD
[1.0.0-rc.1]: https://github.com/omegaalfa/scalar-methods/releases/tag/1.0.0-rc.1
