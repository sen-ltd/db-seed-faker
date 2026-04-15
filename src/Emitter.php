<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker;

/**
 * Orchestrates the actual generation pass: walk tables in declared order,
 * instantiate one generator per column, emit one `INSERT INTO` statement
 * per row (or one multi-row INSERT per table — we pick one-per-row for
 * diff-friendliness: a seed SQL file is something humans read).
 *
 * Row values are held in an in-memory `context` keyed by table name so
 * that later foreign_key generators can reference earlier tables. For
 * 10-100k row seeds this is absolutely fine; for millions of rows you
 * should not be using a seed generator.
 */
final class Emitter
{
    public function __construct(
        private readonly Escaper $escaper,
        private readonly GeneratorFactory $factory,
    ) {
    }

    /**
     * @param array{tables: list<array<string, mixed>>} $config
     * @param callable(string):void $write
     */
    public function emit(array $config, Rng $rng, callable $write): void
    {
        /** @var array<string, list<array<string, string|int|null>>> $context */
        $context = [];

        foreach ($config['tables'] as $table) {
            /** @var string $tableName */
            $tableName = $table['name'];
            /** @var int $count */
            $count = $table['count'];
            /** @var list<array<string, mixed>> $columns */
            $columns = $table['columns'];

            // Build generators once per table. They live for $count iterations.
            $generators = [];
            foreach ($columns as $col) {
                /** @var string $cn */
                $cn = $col['name'];
                $generators[$cn] = $this->factory->build($col);
            }

            $context[$tableName] = [];
            $columnNames = array_keys($generators);

            $identTable = $this->escaper->ident($tableName);
            $identCols = array_map(fn (string $n): string => $this->escaper->ident($n), $columnNames);
            $colList = implode(', ', $identCols);

            if ($count > 0) {
                $write("-- {$tableName}: {$count} rows\n");
            }

            for ($i = 0; $i < $count; $i++) {
                $row = [];
                foreach ($generators as $name => $gen) {
                    $row[$name] = $gen->generate($i, $context, $rng);
                }
                $context[$tableName][] = $row;

                $literals = [];
                foreach ($columnNames as $cn) {
                    $literals[] = $this->escaper->literal($row[$cn]);
                }
                $write(
                    'INSERT INTO ' . $identTable
                    . ' (' . $colList . ') VALUES ('
                    . implode(', ', $literals)
                    . ');' . "\n"
                );
            }

            if ($count > 0) {
                $write("\n");
            }
        }
    }
}
