<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker\Generators;

use SenLtd\DbSeedFaker\Rng;

/**
 * Uniform integer in [min, max] inclusive.
 */
final class NumberGenerator implements GeneratorInterface
{
    public function __construct(
        private readonly int $min,
        private readonly int $max,
    ) {
        if ($min > $max) {
            throw new \InvalidArgumentException("number.min > number.max");
        }
    }

    public function generate(int $rowIndex, array $context, Rng $rng): int
    {
        return $rng->intRange($this->min, $this->max);
    }
}
