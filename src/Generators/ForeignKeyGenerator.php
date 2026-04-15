<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker\Generators;

use SenLtd\DbSeedFaker\Rng;

/**
 * Picks an already-generated row from another table and returns the given
 * column's value. Requires that the target table was generated earlier in
 * the run, which ConfigLoader enforces at config-validation time.
 *
 * The FK value distribution is uniform across the parent rows. A typical
 * posts-per-user seed of 200/50 will thus give each user ~4 posts on
 * average with the natural variance; nothing tries to clump or skew.
 */
final class ForeignKeyGenerator implements GeneratorInterface
{
    public function __construct(
        private readonly string $table,
        private readonly string $column,
    ) {
    }

    public function generate(int $rowIndex, array $context, Rng $rng): string|int|null
    {
        if (!isset($context[$this->table])) {
            throw new \RuntimeException("foreign_key: no generated rows for table '{$this->table}'");
        }
        $rows = $context[$this->table];
        if ($rows === []) {
            throw new \RuntimeException("foreign_key: table '{$this->table}' has zero rows");
        }
        $pick = $rng->intRange(0, count($rows) - 1);
        $row = $rows[$pick];
        if (!array_key_exists($this->column, $row)) {
            throw new \RuntimeException("foreign_key: column '{$this->column}' not found in '{$this->table}'");
        }
        return $row[$this->column];
    }
}
