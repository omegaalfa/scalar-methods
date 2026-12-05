<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Omegaalfa\ScalarMethods\Arr;

const ITERATIONS = 100_000;
const WARMUP = 1;
const SAMPLES = 5;
const RETAINED_CLOSURES = 10_000;

$iterations = max(1, (int) ($argv[1] ?? ITERATIONS));
$options = parseOptions($argv);
$shapes = shapes();

if ($options['child']) {
    $definitions = definitions();
    $input = $shapes[$options['shape']]($options['size']);
    echo json_encode(
        runScenario($definitions[$options['operation']][$options['variant']], $input, $iterations),
        JSON_THROW_ON_ERROR,
    ) . PHP_EOL;
    exit;
}

printf("PHP %s | iterations=%d | warmup=%d | samples=%d | unit=us/op\n", PHP_VERSION, $iterations, WARMUP, SAMPLES);
printf("%-8s %-12s %4s %-14s %-18s %-18s %-18s %-34s\n", 'op', 'shape', 'size', 'case', 'create med/p95', 'reuse med/p95', 'recreate med/p95', 'memory closure/retained/peak/released');

foreach ($shapes as $shape => $factory) {
    foreach ([4, 100] as $size) {
        foreach (definitions() as $operation => $variants) {
            $baselineHash = null;
            foreach (array_keys($variants) as $variant) {
                $result = runInChild($operation, $shape, $size, $variant, $iterations);
                if ($baselineHash === null) {
                    $baselineHash = $result['result_hash'];
                } elseif ($result['result_hash'] !== $baselineHash) {
                    throw new RuntimeException("Benchmark results differ for $operation/$shape/$size.");
                }
                printf(
                    "%-8s %-12s %4d %-14s %8.3f/%-8.3f %8.3f/%-8.3f %8.3f/%-8.3f %8d/%-8d/%-8d/%-8d\n",
                    $operation,
                    $shape,
                    $size,
                    $variant,
                    $result['latency']['create']['median'],
                    $result['latency']['create']['p95'],
                    $result['latency']['reuse']['median'],
                    $result['latency']['reuse']['p95'],
                    $result['latency']['recreate']['median'],
                    $result['latency']['recreate']['p95'],
                    $result['memory']['closure_bytes'],
                    $result['memory']['retained_bytes'],
                    $result['memory']['peak_bytes'],
                    $result['memory']['released_bytes'],
                );
            }
        }
    }
}

/** @return array{child: bool, operation: string, shape: string, size: int, variant: string} */
function parseOptions(array $arguments): array
{
    $options = ['child' => false, 'operation' => '', 'shape' => '', 'size' => 0, 'variant' => ''];

    foreach ($arguments as $argument) {
        if ($argument === '--child') {
            $options['child'] = true;
        } elseif (str_starts_with($argument, '--operation=')) {
            $options['operation'] = substr($argument, 12);
        } elseif (str_starts_with($argument, '--shape=')) {
            $options['shape'] = substr($argument, 8);
        } elseif (str_starts_with($argument, '--size=')) {
            $options['size'] = (int) substr($argument, 7);
        } elseif (str_starts_with($argument, '--variant=')) {
            $options['variant'] = substr($argument, 10);
        }
    }

    return $options;
}

/** @return array<string, \Closure(int): array<array-key, int>> */
function shapes(): array
{
    return [
        'list' => static fn (int $size): array => range(1, $size),
        'associative' => static function (int $size): array {
            $value = [];
            for ($i = 0; $i < $size; ++$i) {
                $value['key-' . $i] = $i + 1;
            }

            return $value;
        },
        'sparse' => static function (int $size): array {
            $value = [];
            for ($i = 0; $i < $size; ++$i) {
                $value[$i * 10] = $i + 1;
            }

            return $value;
        },
    ];
}

/** @return array<string, array<string, \Closure(): \Closure>> */
function definitions(): array
{
    $definitions = [
        'map' => [
            'scalar' => static fn (): \Closure => Arr::map(static fn (int $value): int => $value * 2),
            'native' => static fn (): \Closure => static fn (array $value): array => array_map(static fn (int $item): int => $item * 2, $value),
        ],
        'filter' => [
            'scalar' => static fn (): \Closure => Arr::filter(static fn (int $value): bool => $value % 2 === 0),
            'native' => static fn (): \Closure => static fn (array $value): array => array_filter($value, static fn (int $item): bool => $item % 2 === 0),
        ],
        'reduce' => [
            'scalar' => static fn (): \Closure => Arr::reduce(static fn (int $carry, int $value): int => $carry + $value, 0),
            'native' => static fn (): \Closure => static fn (array $value): int => array_reduce($value, static fn (int $carry, int $item): int => $carry + $item, 0),
        ],
        'get' => [
            'scalar' => static fn (): \Closure => Arr::get('key-2', 0),
            'native' => static fn (): \Closure => static fn (array $value): mixed => array_key_exists('key-2', $value) ? $value['key-2'] : 0,
        ],
        'find' => [
            'scalar' => static fn (): \Closure => Arr::find(static fn (int $value): bool => $value > 2),
            'native' => static fn (): \Closure => static function (array $value): ?int {
                $predicate = static fn (int $item): bool => $item > 2;

                foreach ($value as $item) {
                    if ($predicate($item)) {
                        return $item;
                    }
                }

                return null;
            },
        ],
        'findKey' => [
            'scalar' => static fn (): \Closure => Arr::findKey(static fn (int $value): bool => $value > 2),
            'native' => static fn (): \Closure => static function (array $value): int|string|null {
                $predicate = static fn (int $item): bool => $item > 2;

                foreach ($value as $key => $item) {
                    if ($predicate($item)) {
                        return $key;
                    }
                }

                return null;
            },
        ],
        'any' => [
            'scalar' => static fn (): \Closure => Arr::any(static fn (int $value): bool => $value > 2),
            'native' => static fn (): \Closure => static function (array $value): bool {
                $predicate = static fn (int $item): bool => $item > 2;

                foreach ($value as $item) {
                    if ($predicate($item)) {
                        return true;
                    }
                }

                return false;
            },
        ],
        'all' => [
            'scalar' => static fn (): \Closure => Arr::all(static fn (int $value): bool => $value > 0),
            'native' => static fn (): \Closure => static function (array $value): bool {
                $predicate = static fn (int $item): bool => $item > 0;

                foreach ($value as $item) {
                    if (!$predicate($item)) {
                        return false;
                    }
                }

                return true;
            },
        ],
    ];

    if (PHP_VERSION_ID >= 80600) {
        $definitions['map']['pfa-8.6'] = eval(<<<'PHP'
            return static fn (): Closure => array_map(static fn (int $value): int => $value * 2, ?);
        PHP);
        $definitions['filter']['pfa-8.6'] = eval(<<<'PHP'
            return static fn (): Closure => array_filter(?, static fn (int $value): bool => $value % 2 === 0);
        PHP);
        $definitions['reduce']['pfa-8.6'] = eval(<<<'PHP'
            return static fn (): Closure => array_reduce(?, static fn (int $carry, int $value): int => $carry + $value, 0);
        PHP);
    }

    return $definitions;
}

/** @return array{result_hash: string, latency: array{create: array{median: float, p95: float}, reuse: array{median: float, p95: float}, recreate: array{median: float, p95: float}}, memory: array{closure_bytes: int, retained_bytes: int, peak_bytes: int, released_bytes: int}} */
function runInChild(string $operation, string $shape, int $size, string $variant, int $iterations): array
{
    $command = sprintf(
        '%s %s %d --child --operation=%s --shape=%s --size=%d --variant=%s',
        escapeshellarg(PHP_BINARY),
        escapeshellarg(__FILE__),
        $iterations,
        escapeshellarg($operation),
        escapeshellarg($shape),
        $size,
        escapeshellarg($variant),
    );
    $output = [];
    exec($command, $output, $status);
    if ($status !== 0 || $output === []) {
        throw new RuntimeException("Benchmark child failed for $operation/$shape/$size/$variant.");
    }

    return json_decode(implode('', $output), true, 512, JSON_THROW_ON_ERROR);
}

/** @param \Closure(): \Closure $factory @param array<array-key, int> $input */
function runScenario(\Closure $factory, array $input, int $iterations): array
{
    $configured = $factory();
    $expected = $configured($input);

    if ($configured($input) !== $expected) {
        throw new RuntimeException('Benchmark result is not stable.');
    }

    return [
        'result_hash' => hash('sha256', serialize($expected)),
        'latency' => [
            'create' => measure(static function () use ($factory): void {
                $factory();
            }, $iterations),
            'reuse' => measure(static function () use ($configured, $input): void {
                $configured($input);
            }, $iterations),
            'recreate' => measure(static function () use ($factory, $input): void {
                ($factory())($input);
            }, $iterations),
        ],
        'memory' => measureMemory($factory, $input),
    ];
}

/** @return array{median: float, p95: float} */
function measure(\Closure $operation, int $iterations): array
{
    for ($sample = 0; $sample < WARMUP; ++$sample) {
        for ($i = 0; $i < $iterations; ++$i) {
            $operation();
        }
    }

    $samples = [];
    for ($sample = 0; $sample < SAMPLES; ++$sample) {
        $start = hrtime(true);
        for ($i = 0; $i < $iterations; ++$i) {
            $operation();
        }
        $samples[] = (hrtime(true) - $start) / $iterations / 1000;
    }

    sort($samples);
    $last = count($samples) - 1;

    return ['median' => $samples[(int) floor($last / 2)], 'p95' => $samples[(int) ceil($last * 0.95)]];
}

/** @param \Closure(): \Closure $factory @param array<array-key, int> $input @return array{closure_bytes: int, retained_bytes: int, peak_bytes: int, released_bytes: int} */
function measureMemory(\Closure $factory, array $input): array
{
    gc_collect_cycles();
    $before = memory_get_usage(false);
    $configured = $factory();
    $closureBytes = max(0, memory_get_usage(false) - $before);

    $beforeRetained = memory_get_usage(false);
    $retained = [];
    for ($i = 0; $i < RETAINED_CLOSURES; ++$i) {
        $retained[] = $factory();
    }
    $retainedBytes = max(0, memory_get_usage(false) - $beforeRetained);
    memory_reset_peak_usage();
    $beforeExecution = memory_get_peak_usage(false);
    $configured($input);
    $peakBytes = max(0, memory_get_peak_usage(false) - $beforeExecution);

    unset($retained, $configured);
    gc_collect_cycles();

    return [
        'closure_bytes' => $closureBytes,
        'retained_bytes' => $retainedBytes,
        'peak_bytes' => $peakBytes,
        'released_bytes' => max(0, memory_get_usage(false) - $beforeRetained),
    ];
}
