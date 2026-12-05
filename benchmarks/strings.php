<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Omegaalfa\ScalarMethods\Str;

const DEFAULT_ITERATIONS = 100_000;
const WARMUP_SAMPLES = 2;
const MEASURED_SAMPLES = 7;
const RETAINED_PIPELINES = 10_000;

/** @var array<string, callable(): array{steps: list<Closure>, pipeline: Closure}> $factories */
$factories = [
    'native-reused' => static function (): array {
        $steps = [
            trim(...),
            strtolower(...),
            static fn (string $value): string => str_replace(' ', '-', $value),
            static fn (string $value): string => $value . '.html',
        ];

        return [
            'steps' => $steps,
            'pipeline' => static fn (string $value): string => ($steps[3])(($steps[2])(($steps[1])(($steps[0])($value)))),
        ];
    },
    'scalar-methods-reused' => static function (): array {
        $steps = [
            Str::trim(...),
            Str::toLower(...),
            Str::replace(' ', '-'),
            Str::append('.html'),
        ];

        return [
            'steps' => $steps,
            'pipeline' => static fn (string $value): string => ($steps[3])(($steps[2])(($steps[1])(($steps[0])($value)))),
        ];
    },
    'native-pipe-inline' => static function (): array {
        $pipeline = static fn (string $value): string => $value
            |> trim(...)
            |> strtolower(...)
            |> (static fn (string $part): string => str_replace(' ', '-', $part))
            |> (static fn (string $part): string => $part . '.html');

        return ['steps' => [$pipeline], 'pipeline' => $pipeline];
    },
];

if (PHP_VERSION_ID >= 80600) {
    /** @var Closure(): Closure(string): string $pfaReplaceFactory */
    $pfaReplaceFactory = eval(<<<'PHP'
        return static fn (): Closure => str_replace(' ', '-', ?);
    PHP);

    $factories['pfa-8.6-reused'] = static function () use ($pfaReplaceFactory): array {
        $steps = [
            trim(...),
            strtolower(...),
            $pfaReplaceFactory(),
            static fn (string $value): string => $value . '.html',
        ];

        return [
            'steps' => $steps,
            'pipeline' => static fn (string $value): string => ($steps[3])(($steps[2])(($steps[1])(($steps[0])($value)))),
        ];
    };
}

if (class_exists('Symfony\\Component\\String\\UnicodeString')) {
    $factories['symfony-string'] = static function (): array {
        $pipeline = static fn (string $value): string => (new \Symfony\Component\String\UnicodeString($value))
            ->trim()
            ->lower()
            ->replace(' ', '-')
            ->append('.html')
            ->toString();

        return ['steps' => [$pipeline], 'pipeline' => $pipeline];
    };
}

if (class_exists('Illuminate\\Support\\Str')) {
    $factories['laravel-stringable'] = static function (): array {
        $pipeline = static fn (string $value): string => (string) \Illuminate\Support\Str::of($value)
            ->trim()
            ->lower()
            ->replace(' ', '-')
            ->append('.html');

        return ['steps' => [$pipeline], 'pipeline' => $pipeline];
    };
}

$iterations = max(1, (int) ($argv[1] ?? DEFAULT_ITERATIONS));
$selectedCase = null;
$selectedMode = null;
foreach ($argv as $argument) {
    if (str_starts_with($argument, '--case=')) {
        $selectedCase = substr($argument, 7);
    }
    if (str_starts_with($argument, '--mode=')) {
        $selectedMode = substr($argument, 7);
    }
}

if ($selectedCase !== null) {
    if (!isset($factories[$selectedCase]) || !in_array($selectedMode, ['memory', 'latency'], true)) {
        fwrite(STDERR, "Unknown benchmark case or mode.\n");
        exit(2);
    }

    $result = $selectedMode === 'memory'
        ? measureMemory($factories[$selectedCase])
        : measureLatency($factories[$selectedCase], $iterations);
    echo json_encode($result, JSON_THROW_ON_ERROR) . PHP_EOL;
    exit;
}

printf("PHP %s | iterations=%d | warmup=%d | samples=%d | retained=%d\n", PHP_VERSION, $iterations, WARMUP_SAMPLES, MEASURED_SAMPLES, RETAINED_PIPELINES);
printf("%-24s %8s %8s %8s %8s %10s %10s %10s %10s %10s %10s %10s %10s %10s\n", 'case', 'create50', 'create95', 'reuse50', 'reuse95', 'recreate50', 'recreate95', 'peak', 'steps', 'pipeline', 'full', 'released', 'callables', 'result');

foreach (array_keys($factories) as $name) {
    $memory = runChild($name, 'memory', $iterations);
    $latency = runChild($name, 'latency', $iterations);
    printf(
        "%-24s %8.3f %8.3f %8.3f %8.3f %10.3f %10.3f %10d %10d %10d %10d %10d %10d %s\n",
        $name,
        $latency['create_us']['median'],
        $latency['create_us']['p95'],
        $latency['reuse_us']['median'],
        $latency['reuse_us']['p95'],
        $latency['recreate_us']['median'],
        $latency['recreate_us']['p95'],
        $memory['peak_bytes'],
        $memory['steps_bytes'],
        $memory['pipeline_bytes'],
        $memory['retained_bytes'],
        $memory['released_bytes'],
        $memory['callables'],
        $latency['result'],
    );
}

/** @param callable(): array{steps: list<Closure>, pipeline: Closure} $factory */
function runChild(string $name, string $mode, int $iterations): array
{
    $command = sprintf(
        '%s %s %d --case=%s --mode=%s',
        escapeshellarg(PHP_BINARY),
        escapeshellarg(__FILE__),
        $iterations,
        escapeshellarg($name),
        escapeshellarg($mode),
    );
    $output = [];
    exec($command, $output, $status);
    if ($status !== 0 || $output === []) {
        throw new RuntimeException("Benchmark child failed for $name/$mode.");
    }

    return json_decode(implode('', $output), true, 512, JSON_THROW_ON_ERROR);
}

/** @param callable(): array{steps: list<Closure>, pipeline: Closure} $factory */
function measureMemory(callable $factory): array
{
    $peakBytes = 0;
    $stepsBytes = 0;
    $pipelineBytes = 0;
    $retainedBytes = 0;
    $releasedBytes = 0;
    $callables = 0;

    for ($sample = 0; $sample < WARMUP_SAMPLES + MEASURED_SAMPLES; ++$sample) {
        gc_collect_cycles();
        $beforeRelease = memory_get_usage(false);

        $baseline = memory_get_usage(false);
        $retainedSteps = [];
        for ($i = 0; $i < RETAINED_PIPELINES; ++$i) {
            $retainedSteps[] = $factory()['steps'];
        }
        $stepsDelta = memory_get_usage(false) - $baseline;
        $peakBytes = max($peakBytes, memory_get_peak_usage(false) - $baseline);
        unset($retainedSteps);
        gc_collect_cycles();

        $baseline = memory_get_usage(false);
        $retainedPipelines = [];
        for ($i = 0; $i < RETAINED_PIPELINES; ++$i) {
            $retainedPipelines[] = $factory()['pipeline'];
        }
        $pipelineDelta = memory_get_usage(false) - $baseline;
        $peakBytes = max($peakBytes, memory_get_peak_usage(false) - $baseline);
        unset($retainedPipelines);
        gc_collect_cycles();

        $baseline = memory_get_usage(false);
        $retained = [];
        for ($i = 0; $i < RETAINED_PIPELINES; ++$i) {
            $retained[] = $factory();
        }
        $retainedDelta = memory_get_usage(false) - $baseline;
        $callables = count($retained[0]['steps']);
        $peakBytes = max($peakBytes, memory_get_peak_usage(false) - $baseline);

        unset($retained);
        gc_collect_cycles();
        $releasedDelta = max(0, memory_get_usage(false) - $beforeRelease);

        if ($sample >= WARMUP_SAMPLES) {
            $stepsBytes = max($stepsBytes, $stepsDelta);
            $pipelineBytes = max($pipelineBytes, $pipelineDelta);
            $retainedBytes = max($retainedBytes, $retainedDelta);
            $releasedBytes = max($releasedBytes, $releasedDelta);
        }
    }

    return [
        'peak_bytes' => $peakBytes,
        'steps_bytes' => $stepsBytes,
        'pipeline_bytes' => $pipelineBytes,
        'retained_bytes' => $retainedBytes,
        'released_bytes' => $releasedBytes,
        'callables' => $callables,
    ];
}

/** @param callable(): array{steps: list<Closure>, pipeline: Closure} $factory */
function measureLatency(callable $factory, int $iterations): array
{
    $value = '  Hello World  ';
    $createTimes = [];
    $reuseTimes = [];
    $recreateTimes = [];
    $result = '';

    for ($sample = 0; $sample < WARMUP_SAMPLES + MEASURED_SAMPLES; ++$sample) {
        gc_collect_cycles();

        $start = hrtime(true);
        for ($i = 0; $i < $iterations; ++$i) {
            $unused = $factory();
            unset($unused);
        }
        $createElapsed = (hrtime(true) - $start) / 1_000;

        $operation = $factory();
        $start = hrtime(true);
        for ($i = 0; $i < $iterations; ++$i) {
            $result = ($operation['pipeline'])($value);
        }
        $reuseElapsed = (hrtime(true) - $start) / 1_000;

        $start = hrtime(true);
        for ($i = 0; $i < $iterations; ++$i) {
            $created = $factory();
            $result = ($created['pipeline'])($value);
        }
        $recreateElapsed = (hrtime(true) - $start) / 1_000;

        unset($operation, $created);
        gc_collect_cycles();

        if ($sample >= WARMUP_SAMPLES) {
            $createTimes[] = $createElapsed / $iterations;
            $reuseTimes[] = $reuseElapsed / $iterations;
            $recreateTimes[] = $recreateElapsed / $iterations;
        }
    }

    if ($result !== 'hello-world.html') {
        throw new RuntimeException('Benchmark result mismatch.');
    }

    return [
        'create_us' => summary($createTimes),
        'reuse_us' => summary($reuseTimes),
        'recreate_us' => summary($recreateTimes),
        'result' => $result,
    ];
}

/** @param list<float> $values @return array{median: float, p95: float} */
function summary(array $values): array
{
    sort($values);
    $last = count($values) - 1;

    return [
        'median' => $values[(int) floor($last * 0.50)],
        'p95' => $values[(int) floor($last * 0.95)],
    ];
}
