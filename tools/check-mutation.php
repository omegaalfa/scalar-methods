<?php

declare(strict_types=1);

if ($argc !== 2) {
    fwrite(STDERR, "Usage: check-mutation.php <summary.log>\n");
    exit(2);
}

$summary = file_get_contents($argv[1]);

if ($summary === false) {
    fwrite(STDERR, "Unable to read mutation summary.\n");
    exit(2);
}

preg_match('/^Total:\s+(\d+)$/m', $summary, $totalMatch);
preg_match('/^Killed:\s+(\d+)$/m', $summary, $killedMatch);
preg_match('/^Not Covered:\s+(\d+)$/m', $summary, $notCoveredMatch);
$total = isset($totalMatch[1]) ? (int) $totalMatch[1] : -1;
$killed = isset($killedMatch[1]) ? (int) $killedMatch[1] : -1;
$notCovered = isset($notCoveredMatch[1]) ? (int) $notCoveredMatch[1] : -1;
$msi = $total > 0 ? (int) floor($killed / $total * 100) : -1;
$coverage = $total >= 0 && $notCovered === 0 ? 100 : -1;

printf("Mutation MSI: %d%% (minimum 90%%)\n", $msi);
printf("Mutation code coverage: %d%% (required 100%%)\n", $coverage);

if ($msi < 90 || $coverage !== 100) {
    exit(1);
}
