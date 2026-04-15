<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker\Generators;

use SenLtd\DbSeedFaker\Rng;

/**
 * Sequential integer counter. start defaults to 1.
 *
 * rowIndex is the source of truth rather than an internal counter, so a
 * second pass over the same table with the same config produces the same
 * ids — a property that matters when tests partially regenerate.
 */
final class IncrementGenerator implements GeneratorInterface
{
    public function __construct(private readonly int $start = 1)
    {
    }

    public function generate(int $rowIndex, array $context, Rng $rng): int
    {
        return $this->start + $rowIndex;
    }
}
