<?php

declare(strict_types=1);

namespace Omegaalfa\ScalarMethods\Tests;

use Omegaalfa\ScalarMethods\Arr;
use Omegaalfa\ScalarMethods\Str;

/** @param array<array-key, string> $value */
function acceptStringArray(array $value): void
{
}

function acceptInt(int $value): void
{
}

$strings = ['first' => ' one ', 4 => 'two'];
acceptStringArray(Arr::map(Str::trim(...))($strings));
acceptStringArray(Arr::filter(static fn (string $value): bool => $value !== '')($strings));
acceptInt(Arr::reduce(static fn (int $carry, string $value): int => $carry + strlen($value), 0)($strings));
