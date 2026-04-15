<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker;

/**
 * Loads and validates a JSON seed config.
 *
 * Canonical shape:
 * {
 *   "tables": [
 *     {
 *       "name": "users",
 *       "count": 50,
 *       "columns": [
 *         {"name": "id", "type": "int", "generator": "increment", "start": 1},
 *         ...
 *       ]
 *     }
 *   ]
 * }
 *
 * Validation rules enforced here (errors stop at config time, not row time):
 *   - root is an object with a `tables` array
 *   - each table has a non-empty string name and an integer count >= 0
 *   - each column has a name, type (int|string|text|datetime), generator
 *   - foreign_key columns reference a table that was declared earlier
 *
 * Foreign-key ordering is deliberately NOT resolved by topological sort. We
 * want dependency order to be visible in the source config file, so readers
 * can skim a config top-to-bottom and see what depends on what. The cost is
 * that circular FKs can't be expressed, which is a feature for seed data.
 */
final class ConfigLoader
{
    private const ALLOWED_TYPES = ['int', 'string', 'text', 'datetime'];

    private const ALLOWED_GENERATORS = [
        'increment',
        'number',
        'name',
        'email',
        'sentence',
        'paragraph',
        'datetime',
        'uuid',
        'foreign_key',
        'enum',
    ];

    /**
     * @return array{tables: list<array<string, mixed>>}
     */
    public function load(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new \RuntimeException("config file not found or unreadable: {$path}");
        }
        $raw = file_get_contents($path);
        if ($raw === false) {
            throw new \RuntimeException("cannot read config file: {$path}");
        }
        return $this->parse($raw);
    }

    /**
     * @return array{tables: list<array<string, mixed>>}
     */
    public function parse(string $raw): array
    {
        try {
            /** @var mixed $decoded */
            $decoded = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \RuntimeException('invalid JSON: ' . $e->getMessage());
        }

        if (!is_array($decoded) || !isset($decoded['tables']) || !is_array($decoded['tables'])) {
            throw new \RuntimeException('config must be an object with a "tables" array');
        }

        $tables = [];
        $seenTables = [];

        foreach ($decoded['tables'] as $tIndex => $table) {
            if (!is_array($table)) {
                throw new \RuntimeException("tables[{$tIndex}] must be an object");
            }
            $name = $table['name'] ?? null;
            if (!is_string($name) || $name === '') {
                throw new \RuntimeException("tables[{$tIndex}].name must be a non-empty string");
            }
            if (isset($seenTables[$name])) {
                throw new \RuntimeException("duplicate table name: {$name}");
            }
            $count = $table['count'] ?? null;
            if (!is_int($count) || $count < 0) {
                throw new \RuntimeException("tables[{$tIndex}].count must be a non-negative integer");
            }
            $columns = $table['columns'] ?? null;
            if (!is_array($columns) || $columns === []) {
                throw new \RuntimeException("tables[{$tIndex}].columns must be a non-empty array");
            }

            $normalizedColumns = [];
            foreach ($columns as $cIndex => $col) {
                if (!is_array($col)) {
                    throw new \RuntimeException("tables[{$tIndex}].columns[{$cIndex}] must be an object");
                }
                $cn = $col['name'] ?? null;
                if (!is_string($cn) || $cn === '') {
                    throw new \RuntimeException("tables[{$tIndex}].columns[{$cIndex}].name must be a non-empty string");
                }
                $ct = $col['type'] ?? null;
                if (!is_string($ct) || !in_array($ct, self::ALLOWED_TYPES, true)) {
                    throw new \RuntimeException(
                        "tables[{$tIndex}].columns[{$cIndex}].type must be one of: " . implode(', ', self::ALLOWED_TYPES)
                    );
                }
                $cg = $col['generator'] ?? null;
                if (!is_string($cg) || !in_array($cg, self::ALLOWED_GENERATORS, true)) {
                    throw new \RuntimeException(
                        "tables[{$tIndex}].columns[{$cIndex}].generator must be one of: " . implode(', ', self::ALLOWED_GENERATORS)
                    );
                }

                if ($cg === 'foreign_key') {
                    $fkTable = $col['table'] ?? null;
                    $fkColumn = $col['column'] ?? null;
                    if (!is_string($fkTable) || $fkTable === '' || !is_string($fkColumn) || $fkColumn === '') {
                        throw new \RuntimeException("foreign_key column needs 'table' and 'column' strings");
                    }
                    if (!isset($seenTables[$fkTable])) {
                        throw new \RuntimeException(
                            "foreign_key target '{$fkTable}' must be declared before it is referenced (table '{$name}', column '{$cn}')"
                        );
                    }
                }

                $normalizedColumns[] = $col;
            }

            $tables[] = [
                'name' => $name,
                'count' => $count,
                'columns' => $normalizedColumns,
            ];
            $seenTables[$name] = true;
        }

        return ['tables' => $tables];
    }
}
