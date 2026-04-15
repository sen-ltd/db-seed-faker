<?php

declare(strict_types=1);

namespace SenLtd\DbSeedFaker;

/**
 * Dialect-aware literal and identifier escaper.
 *
 * The escape rule is identical to the one in SEN's csv-to-sql (#135): we
 * double single quotes to form SQL string literals. This is the only
 * universally-safe form — MySQL's backslash escape is conditional on
 * sql_mode, and getting that wrong is an injection hole. The doubled-quote
 * form is the SQL standard and works on MySQL, Postgres, and SQLite equally.
 *
 * Identifier quoting is the one place dialects disagree, so we branch:
 *   - mysql     → `backticks`
 *   - postgres  → "double quotes"
 *   - sqlite    → "double quotes" (standard)
 *
 * All three reject NUL bytes and doubled-quote inner quotes inside identifiers.
 */
final class Escaper
{
    public const DIALECT_MYSQL = 'mysql';
    public const DIALECT_POSTGRES = 'postgres';
    public const DIALECT_SQLITE = 'sqlite';

    public function __construct(private readonly string $dialect)
    {
        if (!in_array($dialect, [self::DIALECT_MYSQL, self::DIALECT_POSTGRES, self::DIALECT_SQLITE], true)) {
            throw new \InvalidArgumentException("unknown dialect: {$dialect}");
        }
    }

    public function literal(string|int|float|bool|null $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            if ($this->dialect === self::DIALECT_POSTGRES) {
                return $value ? 'TRUE' : 'FALSE';
            }
            return $value ? '1' : '0';
        }
        if (is_int($value)) {
            return (string) $value;
        }
        if (is_float($value)) {
            if (!is_finite($value)) {
                throw new \InvalidArgumentException('NaN/Inf cannot be emitted as SQL literal');
            }
            return (string) $value;
        }

        if (strpos($value, "\0") !== false) {
            throw new \InvalidArgumentException('NUL byte in value cannot be escaped');
        }

        return "'" . str_replace("'", "''", $value) . "'";
    }

    public function ident(string $name): string
    {
        if ($name === '' || strpos($name, "\0") !== false) {
            throw new \InvalidArgumentException('invalid identifier');
        }
        if ($this->dialect === self::DIALECT_MYSQL) {
            return '`' . str_replace('`', '``', $name) . '`';
        }
        // postgres + sqlite both use standard double-quoted identifiers.
        return '"' . str_replace('"', '""', $name) . '"';
    }

    public function dialect(): string
    {
        return $this->dialect;
    }
}
