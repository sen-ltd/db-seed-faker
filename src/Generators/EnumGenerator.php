<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker\Generators;

use SenLtd\DbSeedFaker\Rng;

/**
 * Uniformly pick from a small set of scalar values (strings or ints).
 *
 * Use for role = {'admin', 'user', 'guest'}, status codes, locale,
 * anything with a finite enumerable domain.
 */
final class EnumGenerator implements GeneratorInterface
{
    /** @var non-empty-list<string|int> */
    private readonly array $values;

    /**
     * @param list<mixed> $values
     */
    public function __construct(array $values)
    {
        if ($values === []) {
            throw new \InvalidArgumentException('enum.values must be non-empty');
        }
        $clean = [];
        foreach ($values as $v) {
            if (!is_string($v) && !is_int($v)) {
                throw new \InvalidArgumentException('enum.values must be strings or ints');
            }
            $clean[] = $v;
        }
        /** @var non-empty-list<string|int> $clean */
        $this->values = $clean;
    }

    public function generate(int $rowIndex, array $context, Rng $rng): string|int
    {
        return $rng->pick($this->values);
    }
}
