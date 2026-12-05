<?php

declare(strict_types=1);

if ($argc !== 3) {
    fwrite(STDERR, "Usage: check-coverage.php <clover.xml> <minimum-percent>\n");
    exit(2);
}

$report = simplexml_load_file($argv[1]);
$minimum = (float) $argv[2];

if ($report === false || !isset($report->project->metrics)) {
    fwrite(STDERR, "Invalid Clover coverage report.\n");
    exit(2);
}

$metrics = $report->project->metrics;
$statements = (int) $metrics['statements'];
$covered = (int) $metrics['coveredstatements'];
$coverage = $statements === 0 ? 100.0 : ($covered / $statements) * 100;

printf("Line coverage: %.2f%% (minimum %.2f%%)\n", $coverage, $minimum);

if ($coverage + 0.000001 < $minimum) {
    exit(1);
}
