<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker\Generators;

use SenLtd\DbSeedFaker\Rng;

/**
 * A Generator produces one cell value per call.
 *
 * Column config is passed once at construction; the generator caches anything
 * it needs so generate() is hot-path friendly. All randomness flows through
 * the injected Rng so that --seed N produces deterministic output.
 *
 * Return types are deliberately narrow: string|int|null. Floats are not used
 * by any generator today, and bool values round-trip as int per dialect.
 *
 * $rowIndex is 0-based within the table. $context is the already-generated
 * row data for the whole run, keyed by table name, then row index, then
 * column name — used by foreign_key to look up a previously generated id.
 */
interface GeneratorInterface
{
    /**
     * @param array<string, list<array<string, string|int|null>>> $context
     */
    public function generate(int $rowIndex, array $context, Rng $rng): string|int|null;
}
