<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Omegaalfa\ScalarMethods\Arr;
use Omegaalfa\ScalarMethods\Bools;
use Omegaalfa\ScalarMethods\Floats;
use Omegaalfa\ScalarMethods\Str;

const ITERATIONS = 100_000;
const WARMUP = 2;
const SAMPLES = 7;

$iterations = max(1, (int) ($argv[1] ?? ITERATIONS));
$cases = [
    'str-repeat' => [
        static fn (): Closure => Str::repeat(3),
        static fn (string $value): string => str_repeat($value, 3),
        'abc',
        static fn (): Closure => static fn (string $value): string => str_repeat($value, 3),
    ],
    'str-remove-prefix' => [
        static fn (): Closure => Str::removePrefix('prefix-'),
        static fn (string $value): string => str_starts_with($value, 'prefix-') ? substr($value, 7) : $value,
        'prefix-value',
        static fn (): Closure => static fn (string $value): string => str_starts_with($value, 'prefix-') ? substr($value, 7) : $value,
    ],
    'arr-join' => [
        static fn (): Closure => Arr::join('|'),
        static fn (array $value): string => implode('|', $value),
        ['one', 'two', 'three'],
        static fn (): Closure => static fn (array $value): string => implode('|', $value),
    ],
    'float-round' => [
        static fn (): Closure => Floats::round(2, RoundingMode::HalfEven),
        static fn (float $value): float => round($value, 2, RoundingMode::HalfEven),
        1.2345,
        static fn (): Closure => static fn (float $value): float => round($value, 2, RoundingMode::HalfEven),
    ],
    'bool-xor' => [
        static fn (): Closure => Bools::xorWith(true),
        static fn (bool $value): bool => $value xor true,
        false,
        static fn (): Closure => static fn (bool $value): bool => $value xor true,
    ],
];

printf("PHP %s | iterations=%d | warmup=%d | samples=%d\n", PHP_VERSION, $iterations, WARMUP, SAMPLES);
printf("%-22s %12s %12s %12s %12s\n", 'case', 'native reuse', 'library reuse', 'native create', 'library create');

foreach ($cases as $name => [$factory, $native, $input, $nativeFactory]) {
    $nativeReuse = measure(static function () use ($native, $input, $iterations): void {
        for ($i = 0; $i < $iterations; ++$i) {
            $native($input);
        }
    });
    $libraryClosure = $factory();
    $libraryReuse = measure(static function () use ($libraryClosure, $input, $iterations): void {
        for ($i = 0; $i < $iterations; ++$i) {
            $libraryClosure($input);
        }
    });
    $nativeCreate = measure(static function () use ($nativeFactory, $input, $iterations): void {
        for ($i = 0; $i < $iterations; ++$i) {
            ($nativeFactory())($input);
        }
    });
    $libraryCreate = measure(static function () use ($factory, $input, $iterations): void {
        for ($i = 0; $i < $iterations; ++$i) {
            ($factory())($input);
        }
    });

    printf(
        "%-22s %12.3f %12.3f %12.3f %12.3f\n",
        $name,
        $nativeReuse['median'],
        $libraryReuse['median'],
        $nativeCreate['median'],
        $libraryCreate['median'],
    );
    printf(
        "%-22s p95        %8.3f %12.3f %12.3f %12.3f\n",
        '',
        $nativeReuse['p95'],
        $libraryReuse['p95'],
        $nativeCreate['p95'],
        $libraryCreate['p95'],
    );
}

/** @return array{median: float, p95: float} */
function measure(callable $operation): array
{
    for ($sample = 0; $sample < WARMUP; ++$sample) {
        $operation();
    }

    $samples = [];
    for ($sample = 0; $sample < SAMPLES; ++$sample) {
        $start = hrtime(true);
        $operation();
        $samples[] = (hrtime(true) - $start) / 1_000_000;
    }

    sort($samples);
    $last = count($samples) - 1;

    return [
        'median' => $samples[(int) floor($last / 2)],
        'p95' => $samples[(int) ceil($last * 0.95)],
    ];
}
